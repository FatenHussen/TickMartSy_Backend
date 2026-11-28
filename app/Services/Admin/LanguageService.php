<?php

namespace App\Services\Admin;

use App\Http\Resources\Admin\Language\OneResource;
use App\Http\Resources\Admin\Language\AllResource;
use App\Models\Language;
use App\Services\BaseService;
use App\Exceptions\CustomExceptionWithMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class LanguageService extends BaseService
{
    public function __construct(Language $model)
    {
        $this->model        = $model;
        $this->resource     = OneResource::class;
        $this->collection   = AllResource::class;
        $this->pagination = true;
        $this->singleImages = ['flag_icon'];
        $this->searchableFields = ['name', 'code'];
        $this->sortableFields = ['id', 'created_at'];
    }

    /* ================= Language Files ================= */

    public function createLangFiles(string $code): void
    {
        $sourceLang = 'en';

        $sourcePath = resource_path("lang/{$sourceLang}");
        $targetPath = resource_path("lang/{$code}");

        if (!File::exists($sourcePath)) {
            throw new CustomExceptionWithMessage(
                'custom.languages.source_not_found',
                400,
                ['lang' => $sourceLang]
            );
        }

        if (!File::exists($targetPath)) {
            File::makeDirectory($targetPath, 0755, true);
        }

        foreach (File::files($sourcePath) as $file) {
            $targetFile = $targetPath . '/' . $file->getFilename();

            if (!File::exists($targetFile)) {
                File::copy($file->getPathname(), $targetFile);
            }
        }

        $sourceJson = resource_path("lang/{$sourceLang}.json");
        $targetJson = resource_path("lang/{$code}.json");

        if (File::exists($sourceJson) && !File::exists($targetJson)) {
            File::copy($sourceJson, $targetJson);
        }
    }
    /* ================= Override Create ================= */

    public function create($data)
    {
        DB::beginTransaction();

        try {
            if (!empty($data['is_default']) && $data['is_default']) {
                if (array_key_exists('is_active', $data) && ! $data['is_active']) {
                    throw ValidationException::withMessages([
                        'is_active' => __('custom.cannot_deactivate_default_language'),
                    ]);
                }
                $this->model->where('is_default', true)->update(['is_default' => false]);
            }


            $language = $this->model::create($data);

            $this->handleSingleImages($language, $data);

            // Refresh to get updated data
            $language->refresh();

            $this->createLangFiles($language->code);

            Language::forgetLocaleCache();

            DB::commit();

            return new $this->resource($language);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $this->model->newQuery()->orderBy('id')->lockForUpdate()->get();
            $language = $this->model->newQuery()->findOrFail($id);
            $isDefault = array_key_exists('is_default', $data)
                ? (bool) $data['is_default']
                : (bool) $language->is_default;
            $isActive = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : (bool) $language->is_active;

            if ($isDefault && ! $isActive) {
                throw ValidationException::withMessages([
                    'is_active' => __('custom.cannot_deactivate_default_language'),
                ]);
            }

            if ($language->is_default && (! $isDefault || ! $isActive)) {
                throw ValidationException::withMessages([
                    'is_default' => __('custom.language_default_required'),
                ]);
            }

            if ($isDefault) {
                $this->model->newQuery()->whereKeyNot($language->id)->where('is_default', true)->update(['is_default' => false]);
            }

            $updated = parent::update($id, $data);
            Language::forgetLocaleCache();

            return $updated;
        }, 3);
    }
}
