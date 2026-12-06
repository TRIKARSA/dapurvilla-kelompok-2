<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CustomerCatalogController
{
    public function index(Request $request)
    {
        $packages = config('pricelist');
        $category = $request->string('category')->toString();
        if ($category !== '') $packages = array_filter($packages, fn ($package) => $package['category'] === $category);
        $search = trim($request->string('search')->toString());
        if ($search !== '') $packages = array_filter($packages, fn ($package) => str_contains(mb_strtolower(implode(' ', [$package['category'], ...$package['items']])), mb_strtolower($search)));
        return view('customer.catalog.index', ['packages' => $packages, 'categories' => collect(config('pricelist'))->pluck('category')->unique()->values(), 'selectedCategory' => $category]);
    }

    public function calculator()
    {
        return view('customer.calculator');
    }
}
