import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { api } from '../api';
import { useAuth } from '../AuthContext';
import StatusBadge from '../components/StatusBadge';
import { kes } from '../format';

function greeting() {
    const hour = new Date().getHours();
    if (hour < 12) return 'Good morning';
    if (hour < 17) return 'Good afternoon';
    return 'Good evening';
}

// 1250000 -> "1.3M", 84000 -> "84K"
const short = (n) => {
    const v = Number(n ?? 0);
    if (v >= 1e6) return (v / 1e6).toFixed(v >= 1e7 ? 0 : 1).replace(/\.0$/, '') + 'M';
    if (v >= 1e3) return Math.round(v / 1e3) + 'K';
    return String(Math.round(v));
};

// A round top value for the chart axis, e.g. 412000 -> 500000 and 933000 -> 1000000
function niceMax(value) {
    if (value <= 0) return 100000;
    const steps = [100000, 250000, 500000, 750000, 1000000, 2500000, 5000000, 10000000, 25000000, 50000000, 100000000];
    for (const step of steps) {
        if (value <= step) return step;
    }
    return Math.ceil(value / 100000000) * 100000000;
}

function SpendChart({ months }) {
    const top = niceMax(Math.max(...months.map(m => m.total)));
    const ticks = [1, 0.75, 0.5, 0.25, 0];
    const last = months.length - 1;
    const sum = months.reduce((t, m) => t + m.total, 0);
    const avg = sum / months.length;
    const now = months[last].total;
    const before = months[last - 1]?.total ?? 0;
    const change = before > 0 ? Math.round(((now - before) / before) * 100) : null;

    return (
        <>
            <div className="chart-summary">
                <div>
                    <div className="chart-big">{kes(sum).replace('.00', '')}</div>
                    <div className="text-secondary small">Total over six months</div>
                </div>
                <div>
                    <div className="chart-mid">{kes(now).replace('.00', '')}</div>
                    <div className="text-secondary small">
                        This month{change !== null && <> · <span className="fw-semibold text-body">{change >= 0 ? 'up' : 'down'} {Math.abs(change)}%</span> on last month</>}
                    </div>
                </div>
                <div>
                    <div className="chart-big">{kes(Math.round(avg)).replace('.00', '')}</div>
                    <div className="text-secondary small"><span className="avg-key" aria-hidden="true" />Monthly average</div>
                </div>
            </div>
            <div className="chart" role="img" aria-label={'Spending per month: ' + months.map(m => `${m.label} ${kes(m.total)}`).join(', ')}>
                <div className="chart-axis">
                    {ticks.map(t => <span key={t}>{short(top * t)}</span>)}
                </div>
                <div className="chart-plot">
                    {ticks.map(t => <div key={t} className={'chart-grid' + (t === 0 ? ' base' : '')} style={{ bottom: `${t * 100}%` }} />)}
                    {avg > 0 && <div className="chart-avg" style={{ bottom: `${(avg / top) * 100}%` }} />}
                    <div className="chart-bars">
                        {months.map((m, i) => (
                            <div key={m.label} className="chart-col">
                                <div className={'chart-bar' + (i === last ? ' current' : '')} style={{ height: `${(m.total / top) * 100}%` }}>
                                    {m.total > 0 && <span className="chart-val">{short(m.total)}</span>}
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
                <div />
                <div className="chart-labels">
                    {months.map((m, i) => <span key={m.label} className={i === last ? 'current' : ''}>{m.label}</span>)}
                </div>
            </div>
        </>
    );
}

function Split({ title, rows, total }) {
    return (
        <div className="panel">
            <h5 className="mb-1">{title}</h5>
            <p className="text-secondary small mb-3">{kes(total)} in orders</p>
            {rows.length === 0 && <p className="text-secondary m-0">No orders this month yet.</p>}
            <div className="split-list">
                {rows.map(r => {
                    const pct = total > 0 ? Math.round((r.total / total) * 100) : 0;
                    return (
                        <div key={r.name}>
                            <div className="d-flex justify-content-between small mb-1">
                                <span className="fw-semibold">{r.name}</span>
                                <span className="text-secondary">{pct}%</span>
                            </div>
                            <div className="split-track"><div className="split-fill" style={{ width: `${pct}%` }} /></div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}

function Attention({ items }) {
    return (
        <div className="panel p-0 attention">
            <div className="panel-head">
                <h5 className="m-0">Needs your attention</h5>
                {items.length > 0 && <span className="attention-count">{items.length}</span>}
            </div>
            {items.length === 0 && <div className="p-4 text-secondary">Nothing needs your attention right now.</div>}
            {items.map((a, i) => (
                <Link key={i} to={a.link} className="attention-item">
                    <div className="min-w-0">
                        <div className="attention-title">{a.title}</div>
                        <div className="attention-detail">{a.detail}</div>
                    </div>
                    <span className="attention-tag">{a.tag}</span>
                </Link>
            ))}
        </div>
    );
}

export default function Dashboard() {
    const { user } = useAuth();
    const navigate = useNavigate();
    const showRecent = user.role !== 'System Administrator';
    const [data, setData] = useState(null);
    const [recent, setRecent] = useState(null);
    const [error, setError] = useState('');

    const load = () => {
        setError('');
        setData(null);
        setRecent(null);
        api('dashboard').then(setData).catch(e => setError(e.message));
        if (showRecent) api('requests').then(d => setRecent(d.data.slice(0, 6))).catch(() => setRecent([]));
    };
    useEffect(() => { load(); }, []);

    return (
        <>
            <div className="page-head">
                <div>
                    <h2>{greeting()}, {user.name}</h2>
                    <p className="text-secondary m-0">{user.role} at {user.branch}</p>
                </div>
                {user.role === 'Requester' && <Link to="/requests/new" className="btn btn-navy">New request</Link>}
            </div>

            {error && (
                <div className="alert alert-danger d-flex justify-content-between align-items-center mb-0">
                    <span>{error}</span>
                    <button className="btn btn-sm btn-outline-secondary" onClick={load}>Try again</button>
                </div>
            )}
            {!data && !error && <div className="spinner-border text-secondary" role="status" />}

            {data && (
                <div className="stat-row">
                    {data.cards.map(c => (
                        <Link key={c.key} to={c.link} className="panel stat-card fill">
                            <div className="label">{c.label}</div>
                            <div className="stat-value">{c.value}</div>
                        </Link>
                    ))}
                </div>
            )}

            {data?.chart && (
                <div className="row g-3">
                    <div className="col-lg-8">
                        <div className="panel">
                            <div className="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h5 className="mb-1">Spending over six months</h5>
                                    <p className="text-secondary small m-0">Value of purchase orders issued each month. This month is in orange and the dashed line is the average.</p>
                                </div>
                                <Link to="/reports" className="small fw-semibold">Reports</Link>
                            </div>
                            <SpendChart months={data.chart.months} />
                        </div>
                    </div>
                    <div className="col-lg-4">
                        <Split title={data.chart.split_title} rows={data.chart.split} total={data.chart.month_total} />
                    </div>
                </div>
            )}

            {data && (
                <div className="row g-3">
                    {showRecent && (
                        <div className="col-lg-7">
                            <div className="panel p-0">
                                <div className="panel-head">
                                    <h5 className="m-0">Recent purchase requests</h5>
                                    <Link to="/requests" className="small fw-semibold">View all</Link>
                                </div>
                                {!recent && <div className="p-4"><div className="spinner-border spinner-border-sm text-secondary" role="status" /></div>}
                                {recent && recent.length === 0 && <div className="p-4 text-secondary">No requests yet.</div>}
                                {recent && recent.length > 0 && (
                                    <div className="table-responsive">
                                        <table className="table align-middle m-0">
                                            <thead><tr><th>Request</th><th>Requested by</th><th className="text-end">Estimate</th><th>Status</th></tr></thead>
                                            <tbody>
                                                {recent.map(r => (
                                                    <tr key={r.id} role="link" tabIndex={0} style={{ cursor: 'pointer' }}
                                                        onClick={() => navigate(`/requests/${r.id}`)}
                                                        onKeyDown={e => { if (e.key === 'Enter') navigate(`/requests/${r.id}`); }}>
                                                        <td className="fw-semibold">{r.request_no}</td>
                                                        <td>{r.requester}</td>
                                                        <td className="text-end">{kes(r.total_estimate)}</td>
                                                        <td><StatusBadge status={r.status} /></td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </div>
                        </div>
                    )}
                    <div className={showRecent ? 'col-lg-5' : 'col-12'}>
                        <Attention items={data.attention ?? []} />
                    </div>
                </div>
            )}
        </>
    );
}
