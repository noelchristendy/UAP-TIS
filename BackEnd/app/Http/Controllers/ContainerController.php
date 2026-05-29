<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;
use App\Models\Container;
use App\Models\TrackingLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContainerController extends Controller
{
    #[OA\Get(
        path: "/api/v1/gateway/containers",
        summary: "Ambil Data Kontainer via Gateway",
        tags: ["Containers"],
        security: [["bearerAuth" => []]],
        responses: [new OA\Response(response: 200, description: "Berhasil mengambil data")]
    )]
    public function index()
    {
        return response()->json(Container::with('trackingLogs')->get());
    }

    public function search(Request $request)
    {
        $query = Container::with('trackingLogs');
        if ($request->has('type') && $request->type != '') $query->where('waste_type', $request->type);
        if ($request->has('min_weight') && $request->min_weight != '') $query->where('weight_kg', '>=', (float)$request->min_weight);
        return response()->json($query->get());
    }

    public function logs($id)
    {
        $container = Container::with('trackingLogs')->where('container_id', strtoupper($id))->first();
        if (!$container) return response()->json(['message' => 'Data tidak ditemukan'], 404);
        return response()->json($container->trackingLogs);
    }

  #[OA\Post(
        path: "/api/v1/gateway/containers",
        summary: "Tambah Kontainer via Gateway (Admin Only)",
        tags: ["Containers"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["container_id", "waste_type", "weight_kg"],
                properties: [
                    new OA\Property(property: "container_id", type: "string", example: "GD12345"),
                    new OA\Property(property: "waste_type", type: "string", example: "Plastic"),
                    new OA\Property(property: "weight_kg", type: "number", example: 50),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Sukses simpan"),
            new OA\Response(response: 403, description: "Forbidden"),
        ]
    )]
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'container_id' => ['required', 'regex:/^[A-Za-z]{2}\d{5}$/', 'unique:containers,container_id'],
            'waste_type' => 'required|string',
            'weight_kg' => 'required|numeric|min:10|max:5000',
        ]);

        $validator->sometimes('weight_kg', 'max:1000', function ($input) {
            return $input->waste_type === 'Chemical';
        });

        if ($validator->fails()) return response()->json(['errors' => $validator->errors()], 422); 

        $container = Container::create([
            'container_id' => strtoupper($request->container_id),
            'waste_type' => $request->waste_type,
            'weight_kg' => (float)$request->weight_kg,
            'status' => 'Active',
        ]);

        TrackingLog::create(['container_id' => $container->id, 'location' => 'Pintu Masuk', 'description' => 'Registrasi awal sistem']);
        return response()->json(['message' => 'Sukses simpan', 'data' => $container->load('trackingLogs')], 201);
    }

    public function archive($id)
    {
        $container = Container::where('container_id', strtoupper($id))->first();
        if (!$container) return response()->json(['message' => 'Data tidak ditemukan'], 404); 
        $container->update(['status' => 'Archived']);
        return response()->json(['message' => 'Berhasil di-archive', 'data' => $container]);
    }

    public function destroy($id)
    {
        $container = Container::where('container_id', strtoupper($id))->first();
        if (!$container) return response()->json(['message' => 'Data tidak ditemukan'], 404); 
        $container->delete(); 
        return response()->json(['message' => 'Berhasil dihapus']);
    }
}