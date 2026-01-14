<?php

namespace App\Base;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class BaseController extends Controller
{
    protected $message = '';
    protected $key     = '';
    protected $view    = '';
    protected $route   = '';
    protected $compact = [];

    protected $resource = 'Resource';

    protected $permissions = [
        'index'      => 'none',
        'show'       => 'none',
        'store'      => 'none',
        'update'     => 'none',
        'destroy'    => 'none',
        'activation' => 'none',
        'reminder'   => 'none'
    ];

    /**
     * Set custom response message.
     *
     * @param string $message
     * @return void
     */
    public function setMessage($message)
    {
        $this->message = $message;
    }

    /**
     * Set custom response view.
     *
     * @param string $view
     * @return void
     */
    public function setView($view)
    {
        $this->view = $view;
    }

    /**
     * Set custom response key.
     *
     * @param string $key
     * @return void
     */
    public function setKey($key = null)
    {
        $this->key = $key;
    }

    /**
     * Set custom response route.
     *
     * @param string $route
     * @return void
     */
    public function setRoute($route)
    {
        $this->route = $route;
    }

    /**
     * Set custom response compact.
     *
     * @param array $compact
     * @return void
     */
    public function setCompact($compact)
    {
        $this->compact = $compact;
    }

    /**
     * Check if user has permission for a given action.
     *
     * @param string $action
     * @return bool
     */
    public function permission($action)
    {
        if (!array_key_exists($action, $this->permissions)) {
            return false;
        }

        $requiredPermission = $this->permissions[$action];
        if ($requiredPermission === 'none') {
            return true;
        }

        // return Auth::check() && Auth::user()->can($requiredPermission);
    }

    /**
     * Determine if the request expects a JSON response.
     *
     * @param Request $request
     * @return bool
     */
    protected function expectsJson(Request $request)
    {
        return $request->expectsJson() || $request->is('api/*');
    }

    /**
     * Generic response handler for API and web.
     *
     * @param mixed $data
     * @param string $status
     * @param int $code
     * @param array $metadata
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    protected function respond($data = [], $status = 'ok', $code = 200, $metadata = [])
    {
        if ($this->key && !empty($this->key)) {
            $data = [
                $this->key => $data
            ];
        }

        $response = [
            'status'   => $status,
            'method'   => request()->method(),
            'message'  => $this->message ?: 'Success',
            'payload'  => $data,
        ];

        if ($this->expectsJson(request())) {
            return response()->json($response, $code);
        }

        if (!empty($this->compact)) {
            $response['compact'] = $this->compact;
        }

        if ($this->route) {
            return redirect()->route($this->route)->with([
                'message' => $this->message ?: 'Success',
                'status'  => 'ok',
                'page'    => $response
            ]);
        }

        if ($this->view) {
            return Inertia::render($this->view, ['page' => $response]);
        }

        return redirect()->back()->with([
            'message' => $this->message ?: 'Success',
            'status'  => 'ok',
            'page'    => $response
        ]);
    }

    /**
     * Continue response (HTTP 100).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    protected function continueResponse()
    {
        return response()->json(['status' => 'continue'], 100);
    }

    /**
     * Switching Protocols response (HTTP 101).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    protected function switchingProtocolsResponse()
    {
        return response()->json([], 101);
    }

    /**
     * Accepted response (HTTP 202).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    protected function acceptedResponse()
    {
        return response()->json(['status' => 'accepted'], 202);
    }

    /**
     * Created response (HTTP 201).
     *
     * @param mixed $data
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    protected function createdResponse($data = null)
    {
        return $this->respond($data, 'ok', 201);
    }

    /**
     * Edit resource response (HTTP 200).
     *
     * @param mixed $data
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    protected function editResponse($data = null, $hasSheet = false)
    {
        if ($hasSheet) {
            return redirect()->back()->with([
                'message' => $this->message ?: 'Success',
                'status'  => 'success',
                'payload' => $data
            ]);
        }

        return $this->respond($data, 'ok', 200);
    }

    /**
     * Create resource response (HTTP 200).
     *
     * @param mixed $data
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    protected function createResponse($data = null)
    {
        return $this->respond($data, 'ok', 200);
    }

    /**
     * Show resource response (HTTP 200).
     *
     * @param mixed $data
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    protected function showResponse($data = null)
    {
        return $this->respond($data, 'ok', 200);
    }

    /**
     * Success response (HTTP 200).
     *
     * @param mixed $data
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    protected function successResponse($data = [])
    {
        return $this->respond($data, 'ok', 200);
    }

    /**
     * List resources response (HTTP 200).
     *
     * @param mixed $data
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    protected function listResponse($data = null, $compact = [])
    {
        if ($compact) {
            $this->compact = $compact;
        }

        return $this->respond($data, 'ok', 200);
    }

    /**
     * Updated response (HTTP 201).
     *
     * @param mixed $data
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    protected function updatedResponse($data = null)
    {
        return $this->respond($data, 'ok', 200);
    }

    /**
     * No Content response (HTTP 204).
     *
     * @param string $message
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    protected function noContentResponse($message = '')
    {
        $this->message = $message ?: 'No Content';
        return $this->respond([], 'error', 204);
    }

    /**
     * Not Found response (HTTP 404).
     *
     * @param string $message
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    protected function notFoundResponse($message = '')
    {
        $this->message = $message ?: 'Not Found';
        return $this->respond([], 'error', 404);
    }

    /**
     * Reset Content response (HTTP 205).
     *
     * @param string $message
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    protected function resetContentResponse($message = '')
    {
        $this->message = $message ?: 'Reset Content';
        return $this->respond([], 'error', 205);
    }

    /**
     * Partial Content response (HTTP 206).
     *
     * @param string $message
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    protected function partialContentResponse($message = '')
    {
        $this->message = $message ?: 'Partial Content';
        return $this->respond([], 'error', 206);
    }

    /**
     * Deleted response (HTTP 201).
     *
     * @param mixed $id
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    protected function deletedResponse($id = null)
    {
        return $this->respond($id, 'ok', 200);
    }

    /**
     * Exception error response.
     *
     * @param \Exception|null $exception
     * @param int|null $code
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    protected function exceptionResponse($exception = null, $code = null)
    {
        $statusCode = $code ?? ($exception ? ($exception->getCode() ?: 422) : 422);
        $message = $exception ? $exception->getMessage() : 'An error occurred';
        $this->message = $message;

        // Log the exception for debugging
        if ($exception) {
            Log::error('Exception in ' . get_class($this) . ': ' . $message, [
                'exception' => $exception,
                'trace'     => $exception->getTraceAsString()
            ]);
        }

        return $this->respond([], 'error', $statusCode);
    }

    /**
     * Validation error response (HTTP 422).
     *
     * @param mixed $errors
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    protected function validationErrorResponse($errors = null)
    {
        $response = [
            'status'  => 'error',
            'code'    => 422,
            'message' => 'The given data was invalid.',
            'errors'  => $errors
        ];

        if ($this->expectsJson(request())) {
            return response()->json($response, 422);
        }

        if ($this->view) {
            return view($this->view, $response);
        }

        return redirect()->back()->withErrors($errors)->withInput();
    }

    /**
     * Unauthorized response (HTTP 401).
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    protected function unAuthorizeResponse()
    {
        $this->message = $this->message ?: 'Unauthorized access detected.';
        return $this->respond([], 'error', 401);
    }

    /**
     * Custom error response.
     *
     * @param string $message
     * @param int $code
     * @return \Illuminate\Http\JsonResponse|\Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    protected function customErrorResponse($message, $code)
    {
        $this->message = $message;
        return $this->respond([], 'error', $code);
    }
}
