<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\AiAssistant\Models\ChatConversation;
use Modules\AiAssistant\Services\ChatService;
use Modules\AiAssistant\Services\RAGEvaluationService;
use Modules\AiAssistant\Services\ResponseEvaluationService;
use Modules\AiAssistant\Services\SearchService;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\mock;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Create user with minimal required fields - company may not exist in test DB
    $this->user = \App\Models\User::factory()->create();
});

describe('sendMessage', function () {
    it('sends a message and creates a new conversation', function () {
        $chatServiceMock = mock(ChatService::class);
        $chatServiceMock->shouldReceive('processMessage')
            ->once()
            ->andReturn([
                'conversation_id' => 1,
                'message' => 'Test message',
                'response' => 'Test response',
                'confidence_score' => 0.85,
                'sources' => [],
            ]);

        actingAs($this->user)
            ->postJson('/ai-assistant/message', [
                'message' => 'Test message',
            ])
            ->assertSuccessful()
            ->assertJson([
                'conversation_id' => 1,
                'message' => 'Test message',
                'response' => 'Test response',
            ]);
    });

    it('requires message field', function () {
        actingAs($this->user)
            ->postJson('/ai-assistant/message', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['message']);
    });

    it('validates message max length', function () {
        actingAs($this->user)
            ->postJson('/ai-assistant/message', [
                'message' => str_repeat('a', 1001),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['message']);
    });

    it('accepts conversation_id to continue existing conversation', function () {
        $conversation = ChatConversation::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $chatServiceMock = mock(ChatService::class);
        $chatServiceMock->shouldReceive('processMessage')
            ->once()
            ->andReturn([
                'conversation_id' => $conversation->id,
                'message' => 'Follow up message',
                'response' => 'Follow up response',
                'confidence_score' => 0.90,
                'sources' => [],
            ]);

        actingAs($this->user)
            ->postJson('/ai-assistant/message', [
                'message' => 'Follow up message',
                'conversation_id' => $conversation->id,
            ])
            ->assertSuccessful();
    });

    it('validates conversation_id exists', function () {
        actingAs($this->user)
            ->postJson('/ai-assistant/message', [
                'message' => 'Test message',
                'conversation_id' => 999999,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['conversation_id']);
    });

    it('accepts optional filters parameter', function () {
        $chatServiceMock = mock(ChatService::class);
        $chatServiceMock->shouldReceive('processMessage')
            ->once()
            ->with(
                'Test message',
                null,
                ['types' => ['Department']],
                $this->user->id,
                null
            )
            ->andReturn([
                'conversation_id' => 1,
                'message' => 'Test message',
                'response' => 'Test response',
                'confidence_score' => 0.85,
                'sources' => [],
            ]);

        actingAs($this->user)
            ->postJson('/ai-assistant/message', [
                'message' => 'Test message',
                'filters' => ['types' => ['Department']],
            ])
            ->assertSuccessful();
    });

    it('accepts optional llm_provider parameter', function () {
        $chatServiceMock = mock(ChatService::class);
        $chatServiceMock->shouldReceive('processMessage')
            ->once()
            ->andReturn([
                'conversation_id' => 1,
                'message' => 'Test message',
                'response' => 'Test response',
                'confidence_score' => 0.85,
                'sources' => [],
                'llm_provider' => 'anthropic',
            ]);

        actingAs($this->user)
            ->postJson('/ai-assistant/message', [
                'message' => 'Test message',
                'llm_provider' => 'anthropic',
            ])
            ->assertSuccessful();
    });

    it('requires authentication', function () {
        postJson('/ai-assistant/message', [
            'message' => 'Test message',
        ])->assertUnauthorized();
    });
});

describe('getConversation', function () {
    it('retrieves a conversation with messages', function () {
        $conversation = ChatConversation::factory()->create([
            'user_id' => $this->user->id,
        ]);

        actingAs($this->user)
            ->getJson("/ai-assistant/conversation/{$conversation->id}")
            ->assertSuccessful()
            ->assertJson([
                'id' => $conversation->id,
                'user_id' => $this->user->id,
            ]);
    });

    it('returns 404 for non-existent conversation', function () {
        actingAs($this->user)
            ->getJson('/ai-assistant/conversation/999999')
            ->assertNotFound();
    });

    it('prevents unauthorized access to other users conversations', function () {
        $otherUser = \App\Models\User::factory()->create();
        $conversation = ChatConversation::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        actingAs($this->user)
            ->getJson("/ai-assistant/conversation/{$conversation->id}")
            ->assertForbidden();
    });

    it('requires authentication', function () {
        $conversation = ChatConversation::factory()->create();

        $this->getJson("/ai-assistant/conversation/{$conversation->id}")
            ->assertUnauthorized();
    });
});

describe('getUserConversations', function () {
    it('retrieves all conversations for authenticated user', function () {
        ChatConversation::factory()->count(3)->create([
            'user_id' => $this->user->id,
        ]);

        actingAs($this->user)
            ->getJson('/ai-assistant/conversations')
            ->assertSuccessful()
            ->assertJsonStructure([
                'conversations' => [
                    '*' => ['id', 'user_id', 'title', 'created_at'],
                ],
            ])
            ->assertJsonCount(3, 'conversations');
    });

    it('returns empty array when user has no conversations', function () {
        actingAs($this->user)
            ->getJson('/ai-assistant/conversations')
            ->assertSuccessful()
            ->assertJson(['conversations' => []]);
    });

    it('does not return other users conversations', function () {
        ChatConversation::factory()->count(2)->create([
            'user_id' => $this->user->id,
        ]);

        $otherUser = \App\Models\User::factory()->create();
        ChatConversation::factory()->count(3)->create([
            'user_id' => $otherUser->id,
        ]);

        actingAs($this->user)
            ->getJson('/ai-assistant/conversations')
            ->assertSuccessful()
            ->assertJsonCount(2, 'conversations');
    });

    it('requires authentication', function () {
        $this->getJson('/ai-assistant/conversations')
            ->assertUnauthorized();
    });
});

describe('searchSystem', function () {
    it('searches the system with a query', function () {
        $searchServiceMock = mock(SearchService::class);
        $searchServiceMock->shouldReceive('search')
            ->once()
            ->with('test query', [], 10)
            ->andReturn([
                'results' => [
                    ['text' => 'Result 1', 'similarity' => 0.95],
                    ['text' => 'Result 2', 'similarity' => 0.85],
                ],
            ]);

        actingAs($this->user)
            ->postJson('/ai-assistant/search', [
                'query' => 'test query',
            ])
            ->assertSuccessful();
    });

    it('requires query field', function () {
        actingAs($this->user)
            ->postJson('/ai-assistant/search', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['query']);
    });

    it('requires authentication', function () {
        postJson('/ai-assistant/search', [
            'query' => 'test query',
        ])->assertUnauthorized();
    });
});

describe('evaluateRetrieval', function () {
    it('evaluates retrieval quality', function () {
        $ragEvaluationServiceMock = mock(RAGEvaluationService::class);
        $ragEvaluationServiceMock->shouldReceive('evaluateRetrievalQuality')
            ->once()
            ->andReturn([
                'relevance_score' => 0.85,
                'coverage_score' => 0.90,
            ]);

        actingAs($this->user)
            ->postJson('/ai-assistant/evaluate-retrieval', [
                'query' => 'test query',
                'limit' => 10,
            ])
            ->assertSuccessful()
            ->assertJson([
                'success' => true,
                'evaluation' => [
                    'relevance_score' => 0.85,
                    'coverage_score' => 0.90,
                ],
            ]);
    });

    it('requires query field', function () {
        actingAs($this->user)
            ->postJson('/ai-assistant/evaluate-retrieval', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['query']);
    });

    it('validates limit range', function () {
        actingAs($this->user)
            ->postJson('/ai-assistant/evaluate-retrieval', [
                'query' => 'test query',
                'limit' => 100,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['limit']);
    });

    it('requires authentication', function () {
        postJson('/ai-assistant/evaluate-retrieval', [
            'query' => 'test query',
        ])->assertUnauthorized();
    });
});

describe('evaluateResponse', function () {
    it('evaluates response quality', function () {
        $responseEvaluationServiceMock = mock(ResponseEvaluationService::class);
        $responseEvaluationServiceMock->shouldReceive('evaluateComprehensive')
            ->once()
            ->andReturn([
                'quality_score' => 0.88,
                'coherence' => 0.90,
                'relevance' => 0.85,
            ]);

        actingAs($this->user)
            ->postJson('/ai-assistant/evaluate-response', [
                'question' => 'What is the leave policy?',
                'response' => 'Our leave policy allows...',
            ])
            ->assertSuccessful()
            ->assertJson([
                'success' => true,
                'scores' => [
                    'quality_score' => 0.88,
                ],
            ]);
    });

    it('requires question and response fields', function () {
        actingAs($this->user)
            ->postJson('/ai-assistant/evaluate-response', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['question', 'response']);
    });

    it('requires authentication', function () {
        postJson('/ai-assistant/evaluate-response', [
            'question' => 'test',
            'response' => 'test',
        ])->assertUnauthorized();
    });
});

describe('compareResponses', function () {
    it('compares two sets of responses', function () {
        $responseEvaluationServiceMock = mock(ResponseEvaluationService::class);
        $responseEvaluationServiceMock->shouldReceive('compareResponses')
            ->once()
            ->andReturn([
                'winner' => 'a',
                'score_difference' => 0.15,
            ]);

        actingAs($this->user)
            ->postJson('/ai-assistant/compare-responses', [
                'responses_a' => ['Response A1', 'Response A2'],
                'responses_b' => ['Response B1', 'Response B2'],
                'references' => ['Reference 1', 'Reference 2'],
            ])
            ->assertSuccessful()
            ->assertJson([
                'success' => true,
                'comparison' => [
                    'winner' => 'a',
                ],
            ]);
    });

    it('requires all array fields', function () {
        actingAs($this->user)
            ->postJson('/ai-assistant/compare-responses', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['responses_a', 'responses_b', 'references']);
    });

    it('validates array fields contain strings', function () {
        actingAs($this->user)
            ->postJson('/ai-assistant/compare-responses', [
                'responses_a' => [123, 456],
                'responses_b' => ['Response B'],
                'references' => ['Reference'],
            ])
            ->assertStatus(422);
    });

    it('requires authentication', function () {
        postJson('/ai-assistant/compare-responses', [
            'responses_a' => ['Response A'],
            'responses_b' => ['Response B'],
            'references' => ['Reference'],
        ])->assertUnauthorized();
    });
});
