<!-- // // <?php 

// namespace App\Http\Controllers\Admin;

// use App\Http\Controllers\Controller;
// use App\Models\Vehicle;
// use App\Models\VehicleBrand;
// use App\Models\Member;
// use App\Services\V1\VehicleService;
// use Illuminate\Http\Request;

// class VehicleController extends Controller
// {
    // public function __construct(protected VehicleService $vehicleService) {}

    // // 1. List all User Vehicles
    // public function index()
    // {
    //     // Eager load member and model info to prevent N+1 queries
    //     $vehicles = $this->vehicleService->getAllVehiclesPaginated(15);
        
    //     // Return View (adjust path to your actual blade file)
    //     return view('admin.vehicles.index', compact('vehicles'));
    // }

    // // 2. Show Form to Create a Vehicle for a Member
    // public function create()
    // {
    //     $members = Member::all(); // For dropdown
    //     $brands = VehicleBrand::with('models')->get(); // Load Brands + Models for dependent dropdowns
        
    //     return view('admin.vehicles.create', compact('members', 'brands'));
    // }

    // // 3. Store the Vehicle
    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'member_id' => 'required|exists:members,id',
    //         'model_id' => 'required|exists:vehicle_models,id',
    //         'license_plate' => 'required|string|max:20',
    //         'is_default' => 'boolean'
    //     ]);

    //     // Use Service to handle logic
    //     $this->vehicleService->createVehicle($request->member_id, $request->all());

    //     return redirect()->route('admin.vehicles.index')
    //         ->with('success', 'Vehicle added successfully');
    // }

    // // 4. Show Edit Form
    // public function edit($id)
    // {
    //     $vehicle = Vehicle::findOrFail($id);
    //     $members = Member::all();
    //     $brands = VehicleBrand::with('models')->get();

    //     return view('admin.vehicles.edit', compact('vehicle', 'members', 'brands'));
    // }

    // // 5. Update Vehicle
    // public function update(Request $request, $id)
    // {
    //     $vehicle = Vehicle::findOrFail($id);

    //     $request->validate([
    //         'model_id' => 'required|exists:vehicle_models,id',
    //         'license_plate' => 'required|string|max:20',
    //         'is_default' => 'boolean'
    //     ]);

    //     // Use Service to handle "One Default Only" rule
    //     $this->vehicleService->updateVehicle($vehicle, $request->all());

    //     return redirect()->route('admin.vehicles.index')
    //         ->with('success', 'Vehicle updated successfully');
    // }

    // // 6. Delete Vehicle
    // public function destroy($id)
    // {
    //     $vehicle = Vehicle::findOrFail($id);
    //     $vehicle->delete();

    //     return redirect()->route('admin.vehicles.index')
    //         ->with('success', 'Vehicle deleted successfully');
    // }
// }


// <?php

// namespace App\Http\Controllers\Admin;

// use App\Http\Controllers\Controller;
// use App\Models\VehicleBrand;
// use App\Models\VehicleModel;
// use Illuminate\Http\Request;

// class BrandController extends Controller
// {
    // --- BRAND MANAGEMENT ---

    // public function index()
    // {
    //     $brands = VehicleBrand::withCount('models')->get();
    //     return view('admin.brands.index', compact('brands'));
    // }

    // public function store(Request $request)
    // {
    //     $data = $request->validate(['name' => 'required|unique:vehicle_brands,name', 'logo_url' => 'nullable|url']);
    //     VehicleBrand::create($data);
    //     return back()->with('success', 'Brand added');
    // }

    // // --- MODEL MANAGEMENT (Inside Brand Controller for simplicity) ---
    
    // // Show models for a specific brand
    // public function show($id)
    // {
    //     $brand = VehicleBrand::with('models')->findOrFail($id);
    //     return view('admin.brands.show', compact('brand'));
    // }

    // // Add a new Model to a Brand
    // public function storeModel(Request $request, $brandId)
    // {
    //     $request->validate([
    //         'name' => 'required',
    //         'year' => 'required|integer',
    //         'battery_capacity' => 'required|numeric',
    //         'connector_type' => 'required|string'
    //     ]);

    //     VehicleModel::create([
    //         'vehicle_brand_id' => $brandId,
    //         'name' => $request->name,
    //         'year' => $request->year,
    //         'battery_capacity' => $request->battery_capacity,
    //         'connector_type' => $request->connector_type,
    //         'image_url' => $request->image_url
    //     ]);

    //     return back()->with('success', 'Model added to brand');
    // }
// }