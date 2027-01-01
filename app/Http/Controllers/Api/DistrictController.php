<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DistrictRequest;
use App\Http\Resources\DistrictResource;
use App\Models\City;
use App\Models\District;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;

class DistrictController extends Controller
{
    /**
     * Daftar district
     *
     * Semua district, 10 data per halaman, diurutkan berdasarkan kode.
     * Boleh diakses semua user yang login (user, operator, admin).
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function index()
    {
        return DistrictResource::collection(District::orderBy('code')->paginate(10));
    }

    /**
     * Daftar district dalam satu city
     *
     * District milik satu city, 10 data per halaman, diurutkan berdasarkan kode.
     * City yang tidak ada dibalas 404. Boleh diakses semua user yang login.
     */
    #[QueryParameter('page', description: 'Nomor halaman', type: 'int', default: 1)]
    public function byCity(City $city)
    {
        return DistrictResource::collection(
            $city->districts()->orderBy('code')->paginate(10)
        );
    }

    /**
     * Tambah district
     *
     * Hanya untuk admin dan operator. Kode district harus unik dan city harus ada.
     */
    public function store(DistrictRequest $request)
    {
        $district = District::create($request->validated());

        return (new DistrictResource($district))->response()->setStatusCode(201);
    }

    /**
     * Detail district
     *
     * Menyertakan data city induknya. Boleh diakses semua user yang login.
     */
    public function show(District $district)
    {
        $district->load('city');

        return new DistrictResource($district);
    }

    /**
     * Ubah district
     *
     * Hanya untuk admin dan operator. PUT wajib mengirim semua field,
     * PATCH boleh sebagian.
     */
    public function update(DistrictRequest $request, District $district)
    {
        $district->update($request->validated());

        return new DistrictResource($district);
    }

    /**
     * Hapus district
     *
     * Hanya untuk admin dan operator. Data tidak benar-benar dihapus (soft delete)
     * dan bisa dipulihkan admin.
     */
    public function destroy(District $district)
    {
        $district->delete();

        return response()->noContent();
    }

    /**
     * Pulihkan district yang terhapus
     *
     * Hanya untuk admin. City induknya harus aktif.
     */
    #[Response(404, 'District tidak ada atau tidak sedang terhapus', type: 'array{message: string}')]
    #[Response(409, 'City induknya masih terhapus', type: 'array{message: string}')]
    public function restore(int $id)
    {
        $district = District::onlyTrashed()->findOrFail($id);

        abort_if(
            City::onlyTrashed()->whereKey($district->city_id)->exists(),
            409,
            'City is deleted.'
        );

        $district->restore();

        return new DistrictResource($district);
    }
}