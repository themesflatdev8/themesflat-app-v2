<?php

namespace App\Repositories;

use App\Models\Shop;
use Brick\Math\BigNumber;

class ShopRepository
{
    protected $model;
    public function __construct()
    {
        $this->model = new Shop();
    }

    public function updateOrCreate(array $data)
    {
        return $this->model->updateOrInsert(['shopify_domain' => $data['shopify_domain']], $data);
    }

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function findByShopDomain(string $shop)
    {
        return $this->model->where('shopify_domain', $shop)->first();
    }

    public function findById(int $id)
    {
        return $this->model->find($id);
    }
    public function updateById(int $id, array $data)
    {
        return $this->model->where('id', $id)->update($data);
    }
}
