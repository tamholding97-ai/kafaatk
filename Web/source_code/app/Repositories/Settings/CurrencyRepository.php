<?php

namespace App\Repositories\Settings;

use App\Models\Country;

class CurrencyRepository
{
    public function __construct(
        public Country $model
    ) {}

    public function getPaginateData($request, $fields = ['*'])
    {
        return $this->model->select('id', 'currency_name', 'currency_code', 'currency_symbol')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('currency_name', 'like', "%{$request->search}%")
                    ->orWhere('currency_code', 'like', "%{$request->search}%")
                    ->orWhere('currency_symbol', 'like', "%{$request->search}%");
            })
            ->latest('id')
            ->paginate($request->limit ?? 10);
    }

    public function show($id)
    {
        return $this->model->where('id', $id)->first();
    }

    public function store($request)
    {
        return $this->model->create($request);
    }

    public function update($request, $id)
    {
        $currency = $this->model->findOrFail($id);

        return $currency->update($request);
    }

    public function destroy($id)
    {
        $currency = $this->model->findOrFail($id);

        return $currency->destroy($id);
    }
}
