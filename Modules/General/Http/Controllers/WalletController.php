<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Admin\Entities\User;
use Modules\General\Interfaces\WalletRepositoryInterface;
use Modules\General\Http\Requests\WalletRequest;
use Modules\General\Transformers\WalletCollection;
use Modules\General\Transformers\WalletResource;

class WalletController extends Controller
{
    public function __construct(protected WalletRepositoryInterface $walletRepository) {}

    public function index()
    {
        $wallets = $this->walletRepository->all();
        $payload = new WalletCollection($wallets);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $wallet = $this->walletRepository->findOne($id);
        $payload = new WalletResource($wallet);

        return $this->editResponse($payload);
    }

    public function store(WalletRequest $request)
    {
        $wallet = $this->walletRepository->store($request);
        $payload = new WalletResource($wallet);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $wallet = $this->walletRepository->findByUuid($uuid);
        $payload = new WalletResource($wallet);

        return $this->showResponse($payload);
    }

    public function update(WalletRequest $request, $uuid)
    {
        $wallet = $this->walletRepository->update($request, $uuid);
        $payload = new WalletResource($wallet);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->walletRepository->destroy($uuid);

        $this->setMessage(__('Wallet Delete Success...'));
        return $this->deletedResponse();
    }

    public function getWalletForUser(Request $request)
    {
        $request->validate([
            'user_id'    => 'required|exists:users,uuid',
            'company_id' => 'required|exists:users,uuid',
        ]);

        $walletsIds = User::whereIn('uuid', [$request->user_id, $request->company_id])->pluck('id')->toArray();
        $walletNameArray = array_merge([config('app.wallet_name')], $walletsIds);

        $walletName = Str::join($walletNameArray, '-');

        $wallet = $this->walletRepository->findByName($walletName);

        if (!$wallet) {
            return $this->customErrorResponse('Wallet not found', 404);
        }

        $payload = new WalletResource($wallet);

        return $this->showResponse($payload);
    }
}
