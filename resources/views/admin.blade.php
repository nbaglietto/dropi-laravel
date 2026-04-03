<!DOCTYPE html>
<html>
<head>
    <title>Dropi Admin</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100">
    <div class="container mx-auto p-6">
        <h1 class="text-3xl font-bold mb-6">Dropi Integration Panel</h1>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white p-6 rounded shadow">
                <h3 class="text-lg font-semibold mb-2">Products</h3>
                <p class="text-3xl font-bold text-blue-600">{{ $stats['products'] ?? 0 }}</p>
            </div>
            
            <div class="bg-white p-6 rounded shadow">
                <h3 class="text-lg font-semibold mb-2">Orders</h3>
                <p class="text-3xl font-bold text-green-600">{{ $stats['orders'] ?? 0 }}</p>
            </div>
            
            <div class="bg-white p-6 rounded shadow">
                <h3 class="text-lg font-semibold mb-2">Pending</h3>
                <p class="text-3xl font-bold text-yellow-600">{{ $stats['pending_orders'] ?? 0 }}</p>
            </div>
        </div>
        
        <div class="bg-white p-6 rounded shadow">
            <h3 class="text-lg font-semibold mb-4">Actions</h3>
            <form action="{{ route('dropi.sync') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                    Sync Products
                </button>
            </form>
        </div>
    </div>
</body>
</html>