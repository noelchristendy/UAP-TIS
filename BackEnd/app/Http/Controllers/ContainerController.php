<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class ContainerController extends Controller
{
    private function getDummyData()
    {
        if (!Cache::has('wowo_containers')) {
            Cache::put('wowo_containers', [
                [
                    'container_id' => 'AB12345',
                    'waste_type' => 'Plastic',
                    'weight_kg' => 500,
                    'status' => 'Active', // status Active/Archived
                    'tracking_logs' => [
                        ['location' => 'Gudang Pusat', 'timestamp' => now()->toDateTimeString(), 'description' => 'Disimpan']
                    ]
                ]
            ]);
        }
        return Cache::get('wowo_containers');
    }

    private function saveDummyData($data)
    {
        Cache::put('wowo_containers', array_values($data));
    }

    public function index()
    {
        return response()->json($this->getDummyData());
    }

    public function search(Request $request)
    {
        $data = collect($this->getDummyData());
        
        if ($request->has('type') && $request->type != '') {
            $data = $data->where('waste_type', $request->type);
        }
        if ($request->has('min_weight') && $request->min_weight != '') {
            $data = $data->where('weight_kg', '>=', (float)$request->min_weight);
        }
        
        return response()->json($data->values()->all());
    }

    public function logs($id)
    {
        $data = collect($this->getDummyData());
        $container = $data->firstWhere('container_id', strtoupper($id));

        if (!$container) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        return response()->json($container['tracking_logs']);
    }

    public function store(Request $request)
    {
        $data = $this->getDummyData();
        $existingIds = array_column($data, 'container_id');

        $validator = Validator::make($request->all(), [
            'container_id' => [
                'required',
                'regex:/^[A-Za-z]{2}\d{5}$/', 
                function ($attribute, $value, $fail) use ($existingIds) {
                    if (in_array(strtoupper($value), $existingIds)) {
                        $fail('Container ID sudah digunakan.');
                    }
                },
            ],
            'waste_type' => 'required|string',
            'weight_kg' => 'required|numeric|min:10|max:5000',
        ]);

        $validator->sometimes('weight_kg', 'max:1000', function ($input) {
            return $input->waste_type === 'Chemical';
        });

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422); 
        }

        $newContainer = [
            'container_id' => strtoupper($request->container_id),
            'waste_type' => $request->waste_type,
            'weight_kg' => (float)$request->weight_kg,
            'status' => 'Active',
            'tracking_logs' => [
                ['location' => 'Pintu Masuk', 'timestamp' => now()->toDateTimeString(), 'description' => 'Registrasi awal sistem']
            ]
        ];

        $data[] = $newContainer;
        $this->saveDummyData($data);

        return response()->json(['message' => 'Sukses simpan', 'data' => $newContainer], 201);
    }

    public function archive($id)
    {
        $data = $this->getDummyData();
        $index = array_search(strtoupper($id), array_column($data, 'container_id'));

        if ($index === false) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404); 
        }

        $data[$index]['status'] = 'Archived';
        $this->saveDummyData($data);

        return response()->json(['message' => 'Berhasil di-archive', 'data' => $data[$index]]);
    }

    public function destroy($id)
    {
        $data = $this->getDummyData();
        $index = array_search(strtoupper($id), array_column($data, 'container_id'));

        if ($index === false) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404); 
        }

        unset($data[$index]);
        $this->saveDummyData($data);

        return response()->json(['message' => 'Berhasil dihapus']);
    }
}