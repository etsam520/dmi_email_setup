<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-50 text-gray-900 font-sans">

    <div class="flex min-h-screen">
        <aside class="w-64 bg-slate-900 text-white hidden md:block">
            <div class="p-6 text-2xl font-bold border-b border-slate-700">GeminiOS</div>
            <nav class="p-4 space-y-2">
                <a href="#" class="flex items-center space-x-3 p-3 bg-blue-600 rounded-lg"><i data-lucide="layout-dashboard"></i> <span>Dashboard</span></a>
                <a href="#" class="flex items-center space-x-3 p-3 hover:bg-slate-800 rounded-lg"><i data-lucide="bar-chart-3"></i> <span>Analytics</span></a>
                <a href="#" class="flex items-center space-x-3 p-3 hover:bg-slate-800 rounded-lg"><i data-lucide="users"></i> <span>Customers</span></a>
                <a href="#" class="flex items-center space-x-3 p-3 hover:bg-slate-800 rounded-lg"><i data-lucide="settings"></i> <span>Settings</span></a>
            </nav>
        </aside>

        <main class="flex-1 p-8">
            <header class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold">Performance Overview</h1>
                <div class="flex items-center space-x-4">
                    <button class="bg-white border p-2 rounded-full shadow-sm"><i data-lucide="bell" class="w-5 h-5"></i></button>
                    <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center text-white font-bold">JD</div>
                </div>
            </header>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <p class="text-gray-500 text-sm mb-1">Total Revenue</p>
                    <h2 class="text-2xl font-bold">$124,500</h2>
                    <span class="text-green-500 text-sm">↑ 12% vs last month</span>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <p class="text-gray-500 text-sm mb-1">Active Users</p>
                    <h2 class="text-2xl font-bold">14,202</h2>
                    <span class="text-green-500 text-sm">↑ 5.4% vs last month</span>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                    <p class="text-gray-500 text-sm mb-1">Avg. Churn Rate</p>
                    <h2 class="text-2xl font-bold">2.1%</h2>
                    <span class="text-red-500 text-sm">↓ 0.5% (Improving)</span>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100 font-bold">Recent Transactions</div>
                <table class="w-full text-left">
                    <thead class="bg-gray-50 text-gray-400 text-xs uppercase">
                        <tr>
                            <th class="px-6 py-3">Client</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3">Amount</th>
                            <th class="px-6 py-3">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr>
                            <td class="px-6 py-4 font-medium">TechNova Solutions</td>
                            <td class="px-6 py-4"><span class="px-2 py-1 bg-green-100 text-green-700 rounded-md text-xs">Completed</span></td>
                            <td class="px-6 py-4">$12,400</td>
                            <td class="px-6 py-4 text-gray-500">Feb 5, 2026</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 font-medium">Global Logistics Inc</td>
                            <td class="px-6 py-4"><span class="px-2 py-1 bg-yellow-100 text-yellow-700 rounded-md text-xs">Pending</span></td>
                            <td class="px-6 py-4">$8,900</td>
                            <td class="px-6 py-4 text-gray-500">Feb 4, 2026</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        // Initialize Lucide icons
        lucide.createIcons();
    </script>
</body>
</html>
