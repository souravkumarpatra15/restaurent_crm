<?php

namespace App\Controllers\API\V1;

use App\Models\MenuModel;

class ProductController extends ApiBaseController
{
    /** GET /api/v1/categories */
    public function categories()
    {
        $menu = new MenuModel();
        $rows = $menu->getCategories(session('restaurant_id'));
        $categories = array_map(static function (array $row): array {
            return [
                'id'         => (int) $row['id'],
                'name'       => $row['name'],
                'image_url'  => self::imageUrl($row['image'] ?? null),
                'item_count' => (int) ($row['item_count'] ?? 0),
            ];
        }, $rows);

        return $this->ok(['categories' => $categories]);
    }

    /** GET /api/v1/products?category_id=&search=&page=&per_page= */
    public function index()
    {
        $restaurantId = session('restaurant_id');
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = min(100, max(1, (int) ($this->request->getGet('per_page') ?? 40)));
        $menu    = new MenuModel();
        $db      = \Config\Database::connect();

        $builder = $db->table('menu_items mi')
            ->select('mi.*, mc.name as category_name')
            ->join('menu_categories mc', 'mc.id = mi.category_id', 'left')
            ->where('mi.restaurant_id', $restaurantId)
            ->where('mi.is_active', 1);

        $categoryId = $this->request->getGet('category_id');
        if ($categoryId) {
            $builder->where('mi.category_id', (int) $categoryId);
        }
        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') {
            $builder->groupStart()
                ->like('mi.name', $search)
                ->orLike('mi.short_code', $search)
                ->orLike('mi.sku', $search)
                ->groupEnd();
        }

        $total = (int) (clone $builder)->countAllResults();
        $rows  = $builder->orderBy('mi.sort_order', 'ASC')
            ->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id'            => (int) $row['id'],
                'category_id'   => $row['category_id'] !== null ? (int) $row['category_id'] : null,
                'category_name' => $row['category_name'],
                'name'          => $row['name'],
                'description'   => $row['description'],
                'short_code'    => $row['short_code'],
                'image_url'     => self::imageUrl($row['image']),
                'base_price'    => (float) $row['base_price'],
                'tax_percent'   => (float) $row['tax_percent'],
                'tax_type'      => $row['tax_type'],
                'item_type'     => $row['item_type'],
                'food_type'     => $row['food_type'],
                'is_bestseller' => (bool) $row['is_bestseller'],
                'is_recommended'=> (bool) $row['is_recommended'],
                'prep_time_mins'=> $row['prep_time_mins'] !== null ? (int) $row['prep_time_mins'] : null,
                'variants'      => array_map(static fn (array $v): array => [
                    'id'    => (int) $v['id'], 'name' => $v['name'], 'price' => (float) $v['price'],
                ], $menu->getVariants((int) $row['id'])),
                'addon_groups'  => array_map(static function (array $g): array {
                    return [
                        'id'             => (int) $g['id'],
                        'name'           => $g['name'],
                        'selection_type' => $g['selection_type'],
                        'min_selection'  => (int) ($g['min_selection'] ?? 0),
                        'max_selection'  => (int) ($g['max_selection'] ?? 0),
                        'is_required'    => (bool) ($g['is_required'] ?? false),
                        'addons'         => array_map(static fn (array $a): array => [
                            'id' => (int) $a['id'], 'name' => $a['name'], 'price' => (float) $a['price'],
                        ], $g['addons']),
                    ];
                }, $menu->getAddonGroups((int) $row['id'])),
            ];
        }

        return $this->ok([
            'items'    => $items,
            'page'     => $page,
            'per_page' => $perPage,
            'total'    => $total,
            'has_more' => ($page * $perPage) < $total,
        ]);
    }

    private static function imageUrl($image): ?string
    {
        if (empty($image)) return null;
        if (preg_match('#^https?://#i', $image)) return $image;
        return base_url('images/uploads/' . ltrim($image, '/'));
    }
}
