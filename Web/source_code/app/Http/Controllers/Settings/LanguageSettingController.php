<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\LanguageRequest;
use App\Repositories\Settings\LanguageRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class LanguageSettingController extends Controller
{
    public function __construct(
        protected LanguageRepository $repository,
    ) {}

    public function index(Request $request)
    {
        $data['title'] = _trans('common.Languages');
        $data['formTitle'] = _trans('common.Add New Language');
        $data['collection'] = $this->repository->getPaginateData($request);

        if ($request->filled('id')) {
            $data['formTitle'] = _trans('common.Edit Language');
            $data['language'] = $this->repository->show($request->id);
        }

        return view('language.index')->with($data);
    }

    public function store(LanguageRequest $request)
    {
        try {
            $this->repository->store($request->validated());

            return redirect()->route('language.index')->with('success', _trans('common.Language added successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function update(LanguageRequest $request, $id)
    {
        try {
            $this->repository->update($request->validated(), $id);

            Artisan::call('optimize:clear');

            return redirect()->route('language.index')->with('success', _trans('common.Language added successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function setup(Request $request, $id)
    {
        try {
            $selected_language = $this->repository->show($id);
            $local = $selected_language->code;
            $langPath = base_path('lang/'.$local.'/');

            if (! file_exists($langPath)) {

                mkdir($langPath, 0777, true);

                foreach (scandir(base_path('lang/default/')) as $key => $value) {
                    if ($value != '.' && $value != '..') {
                        $file1 = base_path('lang/default/'.$value);
                        if (! file_exists(base_path('lang/'.$selected_language->code.'/'.$value))) {
                            copy($file1, base_path('lang/'.$selected_language->code.'/'.$value));
                        }
                    }
                }
            }

            $defaultFile = 'common.json';
            $availableFiles = [];
            foreach (scandir(base_path('lang/en/')) as $key => $value) {
                if ($key > 1 && pathinfo($value, PATHINFO_EXTENSION) === 'json') {
                    $availableFiles[] = $value;
                    if ($key == 2) {
                        $defaultFile = $value;
                    }
                }
            }

            $languages = [];
            $translatable_file_name = $defaultFile;

            if (file_exists(base_path('lang/'.$selected_language->code.'/'.$defaultFile))) {
                $url = base_path('lang/'.$selected_language->code.'/'.$defaultFile);
                $languages = json_decode(file_get_contents($url), true);
            } else {
                $file1 = base_path('lang/default/'.$defaultFile);
                if (! file_exists(base_path('lang/'.$selected_language->code))) {
                    mkdir(base_path('lang/'.$selected_language->code));
                }
                if (! file_exists(base_path('lang/'.$selected_language->code.'/'.$defaultFile))) {
                    copy($file1, base_path('lang/'.$selected_language->code.'/'.$defaultFile));
                }

                $file2 = base_path('lang/'.$selected_language->code.'/'.$defaultFile);
                $no_of_lines_file_1 = count(file($file1));
                $no_of_lines_file_2 = count(file($file2));

                if ($no_of_lines_file_1 > $no_of_lines_file_2) {
                    $file_contents = file_get_contents($file2);
                    $file_contents = str_replace("\n];", ' ', $file_contents);
                    file_put_contents($file2, $file_contents);
                    $i = $no_of_lines_file_2 - 1;
                    $lines = file($file1);
                    foreach ($lines as $line) {
                        $fp = fopen($file2, 'a');
                        if ($i < $no_of_lines_file_1) {
                            fwrite($fp, $lines[$i]);
                            $i++;
                        }
                        fclose($fp);
                    }
                }

                $languages = json_decode(file_get_contents($file2), true);
            }

            $filter = $request->get('filter', 'a');
            $search = $request->get('search');

            if ($filter) {
                $FilteredLanguages = $this->repository->filterLanguageData($languages, $filter);
            }

            if ($search) {
                $SearchedLanguages = $this->repository->searchLanguageData($languages, $search);
            }

            $data['title'] = _trans('common.'.$selected_language->name.' Language Setup');
            $data['language'] = $selected_language;
            $data['search_data'] = $this->repository->searchData();
            $data['languages'] = $SearchedLanguages ?? $FilteredLanguages ?? $languages;
            $data['translatable_file_name'] = $translatable_file_name;
            $data['available_files'] = $availableFiles;
            $data['current_filter'] = $filter;
            $data['current_search'] = $search;

            return view('language.setup')->with($data);
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    public function updateSingleTerm(Request $request)
    {
        try {
            $language = $this->repository->show($request->id);

            $file_name = $request->translatable_file_name;

            $check_module = explode('::', $file_name);

            if (count($check_module) > 1) {
                $translatable_file_name = $check_module[1];
                $folder = module_path(ucfirst($check_module[0])).'lang/'.$language->code.'/';
            } else {
                $translatable_file_name = $request->translatable_file_name;
                $folder = base_path('lang/'.$language->code.'/');
            }
            $file = $folder.$translatable_file_name;

            if (! file_exists($folder)) {
                mkdir($folder);
            }

            $existingTranslations = [];
            if (file_exists($file)) {
                $existingTranslations = json_decode(file_get_contents($file), true) ?? [];
            }

            $newTranslations = $this->updateTranslationData($existingTranslations, $request->key);

            $json_data = json_encode($newTranslations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            file_put_contents($file, $json_data);

            Artisan::call('cache:clear');

            return response()->json([
                'success' => true,
                'message' => _trans('common.Language term updated successfully'),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => _trans('common.Something went wrong'),
            ]);
        }
    }

    private function updateTranslationData($existingTranslations, $newData)
    {
        foreach ($newData as $key => $value) {
            if (is_array($value)) {
                if (! isset($existingTranslations[$key])) {
                    $existingTranslations[$key] = [];
                }
                $existingTranslations[$key] = $this->updateTranslationData($existingTranslations[$key], $value);
            } else {
                $existingTranslations[$key] = $value;
            }
        }

        return $existingTranslations;
    }

    public function updateLangTerm(Request $request)
    {
        try {
            $language = $this->repository->show($request->id);

            $file_name = $request->translatable_file_name;

            $check_module = explode('::', $file_name);

            if (count($check_module) > 1) {
                $translatable_file_name = $check_module[1];
                $folder = module_path(ucfirst($check_module[0])).'lang/'.$language->code.'/';
            } else {
                $translatable_file_name = $request->translatable_file_name;
                $folder = base_path('lang/'.$language->code.'/');
            }

            $file = $folder.$translatable_file_name;

            if (! file_exists($folder)) {
                mkdir($folder);
            }
            if (file_exists($file)) {
                file_put_contents($file, '');
            }
            $json_data = json_encode($request->key);
            file_put_contents($file, $json_data, true);
            Artisan::call('cache:clear');

            return back()->with('success', _trans('common.language terms updated successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function makeDefault($language_id)
    {
        try {
            $this->repository->makeDefault($language_id);

            return back()->with('success', _trans('common.Language default updated successfully'));
        } catch (Exception $e) {
            return catchHandler($e);
        }
    }

    public function makeActive($id)
    {
        try {
            $this->repository->makeActive($id);

            return back()->with('success', _trans('common.Language status changed successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    public function destroy($id)
    {
        try {
            $this->repository->delete($id);

            return back()->with('success', _trans('common.Language deleted successfully'));
        } catch (Throwable $th) {
            return catchHandler($th);
        }
    }

    public function ajaxLangChange(Request $request)
    {
        try {
            $result = $this->repository->setUserLang($request);

            return response()->json([
                'success' => true,
                'message' => 'Language Changed Successfully',
                'result' => $result,
            ]);
        } catch (Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => _trans('common.Something went wrong.'),
                'result' => null,
            ]);
        }
    }

    public function ajaxFrontendLangChange(Request $request)
    {
        try {
            $result = $this->repository->setFrontendLang($request);

            return response()->json([
                'success' => true,
                'message' => 'Language Changed Successfully',
                'result' => $result,
            ]);
        } catch (Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => _trans('common.Something went wrong.'),
                'result' => null,
            ]);
        }
    }
}
