<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\Request;

class CustomerCatalogController
{
    public function index(Request $request)
    {
        // Read live so menus added, edited or deleted by admins show up at once.
        $packages = Menu::catalog();
        $categories = collect($packages)->pluck('category')->unique()->values()->all();
        $category = $request->string('category')->toString();
        if ($category !== '') $packages = array_filter($packages, fn ($package) => $package['category'] === $category);
        $search = trim($request->string('search')->toString());
        if ($search !== '') $packages = array_filter($packages, fn ($package) => str_contains(mb_strtolower(implode(' ', [$package['category'], $package['name'], ...$package['items']])), mb_strtolower($search)));
        return view('customer.catalog.index', ['packages' => $packages, 'categories' => $categories, 'selectedCategory' => $category]);
    }

    public function calculator()
    {
        return view('customer.calculator');
    }
}
