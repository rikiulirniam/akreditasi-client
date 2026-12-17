<?php

namespace App\Http\Controllers;

use App\Services\TridharmaService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use App\Http\Controllers\Controller;

class MitraController extends Controller
{
    public function __construct(protected TridharmaService $tridharmaService)
    {
    }

    /**
     * Display a listing of Mitra.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $filters = $request->only(['search', 'jenis', 'page', 'per_page']);
        $apiError = null;
        $mitras = [];
        $pagination = ['total' => 0, 'per_page' => 10, 'current_page' => 1, 'last_page' => 1];

        try {
            $response = $this->tridharmaService->getMitraList($filters);
        } catch (ConnectionException) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal',
                'message' => 'Tidak dapat terhubung ke server Tridharma. Silakan coba lagi nanti.',
            ]);
        }

        if ($response->status() === 401) {
            return $this->redirectToLogin();
        }

        if (! $this->successfulResponse($response)) {
            $apiError = $this->responseMessage($response, 'Gagal memuat data Mitra');
        } else {
            $data = $response->json('data', []);
            $data = is_array($data) ? $data : [];
            $mitras = $data['data'] ?? $data; // support both paginated and plain array
            $pagination = [
                'total' => $data['total'] ?? count($mitras),
                'per_page' => $data['per_page'] ?? 10,
                'current_page' => $data['current_page'] ?? 1,
                'last_page' => $data['last_page'] ?? 1,
            ];
        }

        // Determine if modal should be shown based on query parameters
        $showModal = false;
        $editingData = [];
        if ($request->has('create')) {
            $showModal = true;
        } elseif ($request->has('edit')) {
            $editId = $request->query('edit');
            try {
                $response = $this->tridharmaService->get("mitra/{$editId}");
            } catch (ConnectionException) {
                return back()->with('toast', [
                    'type' => 'error',
                    'title' => 'Gagal',
                    'message' => 'Tidak dapat terhubung ke server Tridharma.',
                ]);
            }

            if ($response->status() === 401) {
                return $this->redirectToLogin();
            }

            if ($this->successfulResponse($response)) {
                $editingData = $response->json('data', []);
                $showModal = true;
            }
        }
        
        return view('mitra.index', [
            'mitras' => $mitras,
            'filters' => $filters,
            'pagination' => $pagination,
            'apiError' => $apiError,
            'editing' => $editingData,
            'showModal' => $showModal,
        ]);
    }

    /** Show form for creating a new Mitra */
    public function create(Request $request): View|RedirectResponse
    {
        // Render the index view with a blank editing array to open the modal
        return $this->index($request)->with(['showModal' => true, 'editing' => []]);
    }

    /** Store a newly created Mitra. */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_mitra' => 'required|string|max:255',
            'jenis_mitra' => 'required|string|max:255',
            'alamat' => 'required|string',
            'email' => 'required|email',
            'telepon' => 'required|string|max:50',
        ]);

        try {
            $response = $this->tridharmaService->post('mitra', $validated);
        } catch (ConnectionException) {
            return back()->withInput()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal',
                'message' => 'Tidak dapat terhubung ke server Tridharma. Silakan coba lagi nanti.',
            ]);
        }

        if ($response->status() === 401) {
            return $this->redirectToLogin();
        }

        if ($this->successfulResponse($response)) {
            return redirect()->route('mitra.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil',
                'message' => $this->responseMessage($response, 'Mitra berhasil ditambahkan.'),
            ]);
        }

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal',
            'message' => $this->responseMessage($response, 'Gagal menambahkan Mitra.'),
        ]);
    }

    /** Display the specified Mitra. */
    public function show(int $id): View|RedirectResponse
    {
        try {
            $response = $this->tridharmaService->get("mitra/{$id}");
        } catch (ConnectionException) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal',
                'message' => 'Tidak dapat terhubung ke server Tridharma.',
            ]);
        }

        if ($response->status() === 401) {
            return $this->redirectToLogin();
        }

        if (! $this->successfulResponse($response)) {
            return redirect()->route('mitra.index')->with('toast', [
                'type' => 'error',
                'title' => 'Gagal',
                'message' => $this->responseMessage($response, 'Data Mitra tidak ditemukan.'),
            ]);
        }

        $mitra = $response->json('data', []);

        return view('mitra.show', ['mitra' => $mitra]);
    }

    /** Show the form for editing the specified Mitra. */
    public function edit(Request $request, int $id): View|RedirectResponse
    {
        try {
            $response = $this->tridharmaService->get("mitra/{$id}");
        } catch (ConnectionException) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal',
                'message' => 'Tidak dapat terhubung ke server Tridharma.',
            ]);
        }

        if ($response->status() === 401) {
            return $this->redirectToLogin();
        }

        if (! $this->successfulResponse($response)) {
            return redirect()->route('mitra.index')->with('toast', [
                'type' => 'error',
                'title' => 'Gagal',
                'message' => $this->responseMessage($response, 'Data Mitra tidak ditemukan.'),
            ]);
        }

        $mitra = $response->json('data', []);

        // Render index with editing data to open modal pre‑filled
        return $this->index($request)->with('showModal', true)->with('editing', $mitra);
    }

    /** Update the specified Mitra. */
    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'nama_mitra' => 'required|string|max:255',
            'jenis_mitra' => 'required|string|max:255',
            'alamat' => 'required|string',
            'email' => 'required|email',
            'telepon' => 'required|string|max:50',
        ]);

        try {
            $response = $this->tridharmaService->put("mitra/{$id}", $validated);
        } catch (ConnectionException) {
            return back()->withInput()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal',
                'message' => 'Tidak dapat terhubung ke server Tridharma.',
            ]);
        }

        if ($response->status() === 401) {
            return $this->redirectToLogin();
        }

        if ($this->successfulResponse($response)) {
            return redirect()->route('mitra.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil',
                'message' => $this->responseMessage($response, 'Mitra berhasil diperbarui.'),
            ]);
        }

        return back()->withInput()->with('toast', [
            'type' => 'error',
            'title' => 'Gagal',
            'message' => $this->responseMessage($response, 'Gagal memperbarui Mitra.'),
        ]);
    }

    /** Remove the specified Mitra. */
    public function destroy(int $id): RedirectResponse
    {
        try {
            $response = $this->tridharmaService->delete("mitra/{$id}");
        } catch (ConnectionException) {
            return back()->with('toast', [
                'type' => 'error',
                'title' => 'Gagal',
                'message' => 'Tidak dapat terhubung ke server Tridharma.',
            ]);
        }

        if ($response->status() === 401) {
            return $this->redirectToLogin();
        }

        if ($this->successfulResponse($response)) {
            return redirect()->route('mitra.index')->with('toast', [
                'type' => 'success',
                'title' => 'Berhasil',
                'message' => $this->responseMessage($response, 'Mitra berhasil dihapus.'),
            ]);
        }

        return redirect()->route('mitra.index')->with('toast', [
            'type' => 'error',
            'title' => 'Gagal',
            'message' => $this->responseMessage($response, 'Gagal menghapus Mitra.'),
        ]);
    }

    // ---------------------------------------------------------------------
    // Helper methods (mirroring KerjaSamaController)
    // ---------------------------------------------------------------------
    protected function successfulResponse($response): bool
    {
        return $response->successful();
    }

    protected function responseMessage($response, string $fallback = ''): string
    {
        if ($response->json('message')) {
            return $response->json('message');
        }
        return $fallback;
    }

    protected function redirectToLogin(): RedirectResponse
    {
        return redirect()->route('login');
    }
}

