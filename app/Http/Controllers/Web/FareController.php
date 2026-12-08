<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Fares;

class FareController extends Controller
{
    public function __construct(private Fares $fares)
    {
        parent::__construct($this->fares);
    }

    public function index()
    {
        $modelClass = $this->fares->getModelInstance()::class;
        $this->authorize('viewAny', $modelClass);

        $data = array_merge(
            ['fares' => $this->fares->allByRole(current_role() ?? 'guest')],
            $this->fares->getIndexData()
        );

        return $this->isApiRequest()
            ? $this->apiResponse($this->formatModelData($data))
            : view($this->getBladePath(), $data);
    }

    public function createPage()
    {
        $model = $this->fares->getModelInstance();
        $this->authorize('create', $model::class);

        return view($this->getBladePath(), $this->fares->getFormData());
    }

    public function editPage($id = null)
    {
        $id = request()->route('id') ?? $id;

        abort_if($id === null, 404);

        $fare = $this->fares->findById((int) $id);
        $this->authorize('update', $fare);

        return view($this->getBladePath(), array_merge(
            ['data' => $fare],
            $this->fares->getFormData($fare)
        ));
    }

    protected function getBladePath(?string $override = null): string
    {
        $view = parent::getBladePath($override);

        return str_starts_with($view, 'role.')
            ? substr($view, \strlen('role.'))
            : $view;
    }
}
