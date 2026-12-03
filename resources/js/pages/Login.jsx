import { useState } from 'react';
import { useAuth } from '../AuthContext';

export default function Login() {
    const { login, notice } = useAuth();
    const [username, setUsername] = useState('');
    const [password, setPassword] = useState('');
    const [show, setShow] = useState(false);
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);

    async function submit(e) {
        e.preventDefault();
        setError('');
        setBusy(true);
        try {
            await login(username.trim(), password);
        } catch (err) {
            setError(err.status === 422 ? 'Enter your username and password.' : err.message);
        } finally {
            setBusy(false);
        }
    }

    return (
        <div className="login-page" data-bs-theme="dark">
            <header className="login-top">
                <div>A-Solar Power Works<small>PROCUREMENT SYSTEM</small></div>
            </header>

            <main className="login-center">
                <form className="login-card" data-bs-theme="light" onSubmit={submit} noValidate>
                    <h1 className="mb-4">Welcome back</h1>

                    {notice && <div className="alert alert-warning py-2">{notice}</div>}
                    {error && <div className="alert alert-danger py-2" role="alert">{error}</div>}

                    <div className="form-floating mb-3">
                        <input id="username" className="form-control" placeholder="Username" autoComplete="username"
                               autoFocus value={username} onChange={e => setUsername(e.target.value)} />
                        <label htmlFor="username">Username</label>
                    </div>
                    <div className="form-floating mb-4">
                        <input id="password" className="form-control" placeholder="Password" autoComplete="current-password"
                               type={show ? 'text' : 'password'} value={password} style={{ paddingRight: 64 }}
                               onChange={e => setPassword(e.target.value)} />
                        <label htmlFor="password">Password</label>
                        <button type="button" className="pw-toggle" onClick={() => setShow(!show)}>{show ? 'Hide' : 'Show'}</button>
                    </div>

                    <button className="btn btn-brand btn-lg w-100" disabled={busy}>
                        {busy ? <span className="spinner-border spinner-border-sm" /> : 'Log in'}
                    </button>
                </form>
            </main>

            <footer className="login-foot">REQUESTS &nbsp;|&nbsp; APPROVALS &nbsp;|&nbsp; ORDERS &nbsp;|&nbsp; INVOICES &nbsp;|&nbsp; AUDIT TRAIL</footer>
        </div>
    );
}