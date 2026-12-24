import { Head, router, useForm, usePoll } from '@inertiajs/react';
import { useEffect } from 'react';
import type { FormEvent } from 'react';

type ImportRow = {
    id: number;
    original_name: string;
    status: string;
    total_rows: number;
    processed_rows: number;
    failed_rows: number;
    error_message: string | null;
    row_errors: { row: number; message: string }[] | null;
};

export default function Imports({ imports }: { imports: ImportRow[] }) {
    const { setData, post, progress, processing, errors } = useForm<{
        file: File | null;
    }>({ file: null });

    const running = imports.some((item) => ['pending', 'processing'].includes(item.status));

    // Ask only for the imports list, once a second, and only while something is running
    const { start, stop } = usePoll(1000, { only: ['imports'] }, { autoStart: false });

    useEffect(() => {
        if (running) {
            start();
        }

        return stop;
    }, [running]);

    function percent(item: ImportRow) {
        return item.total_rows > 0 ? Math.floor((item.processed_rows / item.total_rows) * 100) : 0;
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/imports');
    }

    return (
        <main className="mx-auto max-w-xl space-y-6 p-6 text-gray-900">
            <Head title="Imports" />

            <header className="flex items-center justify-between">
                <h1 className="text-xl font-semibold">CSV Importer</h1>
                <button type="button" className="text-sm underline" onClick={() => router.post('/logout')}>
                    Log out
                </button>
            </header>

            <form onSubmit={submit} className="space-y-3">
                <label htmlFor="file" className="block font-medium">
                    Customer CSV (max 20 MB)
                </label>
                <input
                    id="file"
                    type="file"
                    className="block w-full text-sm file:mr-3 file:cursor-pointer file:rounded file:border file:px-4 file:py-2"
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
                    <li key={item.id} className="space-y-1 py-2">
                        <div className="flex justify-between">
                            <span>{item.original_name}</span>
                            <span>{item.status}</span>
                        </div>

                        {item.status === 'processing' && (
                            <div>
                                <progress
                                    className="w-full"
                                    value={percent(item)}
                                    max={100}
                                    aria-label={`Importing ${item.original_name}`}
                                />
                                <p className="text-sm">
                                    {percent(item)}% ({item.processed_rows.toLocaleString()} of{' '}
                                    {item.total_rows.toLocaleString()} rows)
                                </p>
                            </div>
                        )}

                        {item.error_message && (
                            <p role="alert" className="text-sm text-red-600">
                                {item.error_message}
                            </p>
                        )}

                        {item.failed_rows > 0 && (
                            <details className="text-sm">
                                <summary>{item.failed_rows} row(s) skipped</summary>
                                <ul>
                                    {item.row_errors?.map((error) => (
                                        <li key={error.row}>
                                            Row {error.row}: {error.message}
                                        </li>
                                    ))}
                                </ul>
                            </details>
                        )}
                    </li>
                ))}
            </ul>
        </main>
    );
}
