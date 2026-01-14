<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\MenuRepositoryInterface;
use Modules\General\Http\Requests\MenuRequest;
use Modules\General\Transformers\MenuCollection;
use Modules\General\Transformers\MenuResource;

class MenuController extends Controller
{
    public function __construct(protected MenuRepositoryInterface $menuRepository) {}

    public function index()
    {
        $menus = $this->menuRepository->all();
        $payload = new MenuCollection($menus);

        $this->setView('Backend/Menu/Index');
        $this->setMessage('Menu fetched successfully.');

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $menu = $this->menuRepository->findByUuid($id);
        $payload = new MenuResource($menu);

        $this->setView('Backend/Menu/Edit');
        return $this->editResponse($payload);
    }

    public function store(MenuRequest $request)
    {
        $menu = $this->menuRepository->store($request);
        $payload = new MenuResource($menu);

        $this->setRoute('admin.menus.index');
        $this->setMessage('Menu created successfully.');

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $menu = $this->menuRepository->findByUuid($uuid);
        $payload = new MenuResource($menu);

        $this->setView('Backend/Menu/Show');
        $this->setMessage('Menu fetched successfully.');
        return $this->showResponse($payload);
    }

    public function update(MenuRequest $request, $uuid)
    {
        $menu = $this->menuRepository->update($request, $uuid);
        $payload = new MenuResource($menu);

        $this->setRoute('admin.menus.index');
        $this->setMessage('Menu updated successfully.');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->menuRepository->destroy($uuid);

        $this->setMessage('Menu deleted successfully.');
        return $this->deletedResponse();
    }

    public function getMenus()
    {
        $menuCategories = $this->menuRepository->getMenus();

        $this->setMessage('Menu fetched successfully.');
        $this->setKey('data');
        return $this->listResponse($menuCategories);
    }
}
