// A menu link and a menu section (a heading with its links)
const link = (label, to) => ({ label, to });
const section = (label, items) => ({ label, items });

const DASHBOARD = link('Dashboard', '/');
const APPROVALS = link('Approvals', '/approvals');
const REQUESTS = link('Purchase requests', '/requests');
const QUOTES = link('Quotations', '/quotations');
const ORDERS = link('Purchase orders', '/orders');
const INVOICES = link('Invoices', '/invoices');
const VENDORS = link('Vendors', '/vendors');
const ITEMS = link('Items', '/items');
const BUDGETS = link('Budgets', '/budgets');
const REPORTS = link('Reports', '/reports');
const AUDIT = link('Audit log', '/audit-log');
const SETTINGS = link('Settings', '/settings');

export const MENUS = {
    'Requester': [section('Workspace', [DASHBOARD, link('New request', '/requests/new'), REQUESTS, link('Deliveries', '/orders')])],
    'Branch Manager': [section('Workspace', [DASHBOARD, APPROVALS, REQUESTS, ORDERS]), section('Management', [REPORTS])],
    'Procurement Administrator': [section('Workspace', [DASHBOARD, APPROVALS, REQUESTS, QUOTES, ORDERS, INVOICES]), section('Catalogue', [VENDORS, ITEMS]), section('Management', [REPORTS])],
    'Finance Officer': [section('Workspace', [DASHBOARD, APPROVALS, REQUESTS, QUOTES, ORDERS, INVOICES]), section('Management', [BUDGETS, VENDORS, REPORTS])],
    'Head Office Manager': [section('Workspace', [DASHBOARD, APPROVALS, REQUESTS, QUOTES, ORDERS, INVOICES]), section('Management', [BUDGETS, VENDORS, REPORTS, SETTINGS, AUDIT])],
    'System Administrator': [section('Workspace', [DASHBOARD]), section('Administration', [link('Team', '/users'), SETTINGS, AUDIT])],
};

export const TASKS = {
    'Requester': ['Raise a purchase request and track it from submission to delivery.', 'Record goods received at your branch when a colleague raised the request.'],
    'Branch Manager': ['Approve requests from your branch or send them back for changes.', 'Follow your branch spending and performance in Reports.'],
    'Procurement Administrator': ['Approve requests at your level.', 'Record and compare vendor quotations and issue purchase orders.', 'Follow deliveries and resolve invoice exceptions.'],
    'Finance Officer': ['Approve over-budget and high-value requests.', 'Set branch budgets and enter supplier invoices.', 'Match invoices to orders and deliveries.'],
    'Head Office Manager': ['Approve high-value requests.', 'Review budgets and reports.', 'Check the settings and the audit log.'],
    'System Administrator': ['Create users and assign roles and branches.', 'Set the approval limits and business rules.', 'Review the audit log to see who did what and when.'],
};