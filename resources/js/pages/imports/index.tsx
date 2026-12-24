import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

type ImportRow = { id: number; original_name: string; status: string };

export default function Imports({ imports }: { imports: ImportRow[] }) {
    const { setData, post, progress, processing, errors } = useForm<{
        file: File | null;
    }>({ file: null });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/imports');
    }

    return (
        <div className="max-w-xl space-y-6 p-6">
            <Head title="Imports" />

            <form onSubmit={submit} className="space-y-3">
                <label htmlFor="file" className="block font-medium">
                    Customer CSV (max 20 MB)
                </label>
                <input
                    id="file"
                    type="file"
                    accept=".csv,text/csv"
                    onChange={(e) => setData('file', e.target.files?.[0] ?? null)}
                />

                {errors.file && (
                    <p role="alert" className="text-sm text-red-600">
                        {errors.file}
                    </p>
                )}

                {progress && (
                    <div>
                        <progress className="w-full" value={progress.percentage} max={100} />
                        <p className="text-sm">Uploading {progress.percentage}%</p>
                    </div>
                )}

                <button
                    type="submit"
                    disabled={processing}
                    className="rounded border px-4 py-2 disabled:opacity-50"
                >
                    Upload
                </button>
            </form>

            <ul className="divide-y">
                {imports.map((item) => (
                    <li key={item.id} className="flex justify-between py-2">
                        <span>{item.original_name}</span>
                        <span>{item.status}</span>
                    </li>
                ))}
            </ul>
        </div>
    );
}
