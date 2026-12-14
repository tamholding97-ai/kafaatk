<?php

use Illuminate\Support\Facades\Route;
use Modules\EmployeeDocuments\Http\Controllers\UserDocumentController;

Route::middleware(['auth'])->group(function () {
    Route::prefix('documents')->controller(UserDocumentController::class)->group(function () {
        Route::get('/types', 'types')->name('documents.types.index')->middleware('PermissionCheck:official_document_type_read');
        Route::get('types/create', 'typeCreate')->name('documents.types.create')->middleware('PermissionCheck:official_document_type_create');
        Route::post('types/store', 'typeStore')->name('documents.types.store')->middleware('PermissionCheck:official_document_type_create');
        Route::get('types/edit/{id}', 'typeEdit')->name('documents.types.edit')->middleware(['PermissionCheck:official_document_type_update']);
        Route::put('types/update/{id}', 'typeUpdate')->name('documents.types.update')->middleware(['PermissionCheck:official_document_type_update']);
        Route::get('types/delete/{id}', 'typeDelete')->name('documents.types.destroy')->middleware('PermissionCheck:official_document_type_delete');

        Route::prefix('document-request')->group(function () {
            Route::get('/', 'documentRequest')->name('document-request.index')->middleware('PermissionCheck:official_document_request_read');
            Route::get('/followup', 'followupDocumentRequest')->name('document-request.followup')->middleware('PermissionCheck:official_document_request_read');
            Route::get('/create', 'documentRequestCreate')->name('document-request.create')->middleware('PermissionCheck:official_document_request_create');
            Route::post('/store', 'documentRequestStore')->name('document-request.store')->middleware('PermissionCheck:official_document_request_create');
            Route::get('/edit/{id}', 'documentRequestEdit')->name('document-request.edit')->middleware(['PermissionCheck:official_document_request_update']);
            Route::put('/update/{id}', 'documentRequestUpdate')->name('document-request.update')->middleware(['PermissionCheck:official_document_request_update']);
            Route::get('/delete/{id}', 'documentRequestDestroy')->name('document-request.destroy')->middleware('PermissionCheck:official_document_request_delete');
            Route::post('/get-template', 'documentRequestGetTemplate')->name('document-request.get-template');
            Route::get('/approve/{id}', 'documentRequestApproveForm')->name('document-request.approve.form')->middleware(['PermissionCheck:official_document_request_update']);
            Route::post('/approve/store/{id}', 'documentRequestApproveStore')->name('document-request.approve.store')->middleware(['PermissionCheck:official_document_request_update']);
            Route::get('/download/{id}', 'documentRequestDownload')->name('document-request.download')->middleware('PermissionCheck:official_document_request_read');
        });
    });
});
