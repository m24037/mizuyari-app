<x-app-layout>
    <div class="max-w-2xl mx-auto p-4">
        <h1 class="text-xl font-bold mb-4">植物をCSVから取り込む</h1>

        <p class="text-sm text-gray-600 mb-2">UTF-8のCSV（最大500行、2MBまで）。見出し行は次のとおりです。</p>
        <pre class="bg-gray-100 p-2 text-sm mb-4">name,species,location,pot_size,daily_base_ml,default_interval_days</pre>

        <p class="text-sm text-gray-600 mb-4">
            同じ名前の植物は登録できません。同じ種類を複数育てる場合は、「バジル①」「バジル②」「窓際のバジル」のように、区別できる名前を付けてください。
        </p>

        @if (session('import_errors'))
            <div class="bg-red-50 text-red-700 p-3 mb-4 rounded">
                <p class="font-bold">取り込めませんでした（1件も保存されていません）</p>
                <ul class="list-disc ml-5">
                    @foreach (session('import_errors') as $line => $message)
                        <li>@if (is_int($line)){{ $line }}行目：@endif{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @error('file')
            <p class="text-red-700 mb-2">{{ $message }}</p>
        @enderror

        <form method="POST" action="{{ route('plants.import.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="file" name="file" accept=".csv,text/csv" required>
            <button type="submit" class="ml-2 px-4 py-2 bg-green-600 text-white rounded">取り込む</button>
        </form>
    </div>
</x-app-layout>