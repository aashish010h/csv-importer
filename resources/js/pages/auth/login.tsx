import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

type Demo = { email: string; password: string } | null;

const input = 'mt-1 w-full rounded border border-gray-300 px-3 py-2';

export default function Login({ demo }: { demo: Demo }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/login', { onFinish: () => reset('password') });
    }

    return (
        <main className="flex min-h-screen flex-col items-center justify-center gap-4 bg-gray-50 p-4 text-gray-900">
            <Head title="Log in" />

            <form onSubmit={submit} className="w-full max-w-sm space-y-4 rounded-lg border border-gray-200 bg-white p-6">
                <h1 className="text-xl font-semibold">CSV Importer</h1>

                <label className="block text-sm">
                    Email
                    <input type="email" required autoComplete="username" className={input} value={data.email} onChange={(e) => setData('email', e.target.value)} />
                </label>

                <label className="block text-sm">
                    Password
                    <input type="password" required autoComplete="current-password" className={input} value={data.password} onChange={(e) => setData('password', e.target.value)} />
                </label>

                {errors.email && (
                    <p role="alert" className="text-sm text-red-600">
                        {errors.email}
                    </p>
                )}

                <button type="submit" disabled={processing} className="w-full rounded bg-gray-900 py-2 text-white disabled:opacity-50">
                    Log in
                </button>
            </form>

            {demo && (
                <div className="w-full max-w-sm rounded-lg border border-dashed border-gray-300 p-4 text-sm">
                    <p className="font-medium">Demo account</p>
                    <p>Email: {demo.email}</p>
                    <p>Password: {demo.password}</p>
                    <button type="button" className="mt-2 underline" onClick={() => setData({ ...demo, remember: false })}>
                        Fill in these details
                    </button>
                    <p className="mt-2 text-gray-600">Shared account: please do not upload real data.</p>
                </div>
            )}
        </main>
    );
}
