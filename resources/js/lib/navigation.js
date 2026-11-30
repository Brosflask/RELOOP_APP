// Developer 1: the menu for each role. Modules add their links here, not per page.
// Links whose route is not registered yet are hidden automatically.

export const roleMenus = {
    household: [
        { label: 'My pickups', route: 'household.collections.index' },
        { label: 'Request a pickup', route: 'household.collections.create' },
        { label: 'Marketplace', route: 'marketplace.index' },
        { label: 'Messages', route: 'messages.index' },
    ],
    collector: [
        { label: 'Dashboard', route: 'collector.dashboard' },
        { label: 'Collections', route: 'collector.records.index' },
        { label: 'Batches', route: 'collector.batches.index' },
    ],
    recycler: [
        { label: 'Dashboard', route: 'recycler.dashboard' },
        { label: 'Incoming batches', route: 'recycler.batches.index' },
        { label: 'Processing', route: 'recycler.processing.index' },
        { label: 'Lots', route: 'lots.index' },
        { label: 'My listings', route: 'listings.index' },
        { label: 'Orders', route: 'orders.index' },
        { label: 'Messages', route: 'messages.index' },
    ],
    artisan: [
        { label: 'Dashboard', route: 'artisan.dashboard' },
        { label: 'My listings', route: 'listings.index' },
        { label: 'Marketplace', route: 'marketplace.index' },
        { label: 'Orders', route: 'orders.index' },
        { label: 'Messages', route: 'messages.index' },
    ],
    buyer: [
        { label: 'Dashboard', route: 'buyer.dashboard' },
        { label: 'Marketplace', route: 'marketplace.index' },
        { label: 'Orders', route: 'orders.index' },
        { label: 'Messages', route: 'messages.index' },
        { label: 'Complaints', route: 'complaints.index' },
    ],
    admin: [
        { label: 'Reports', route: 'admin.reports.index' },
        { label: 'Users', route: 'admin.users.index' },
        { label: 'Verifications', route: 'admin.verifications.index' },
        { label: 'Collections', route: 'admin.collections.index' },
        { label: 'Transactions', route: 'admin.transactions.index' },
        { label: 'Complaints', route: 'admin.complaints.index' },
        { label: 'Disputes', route: 'admin.disputes.index' },
        { label: 'Reviews', route: 'admin.reviews.index' },
        { label: 'Audit log', route: 'admin.audit.index' },
    ],
};

/** Links for a role, keeping only routes that exist. */
export function menuFor(role) {
    return (roleMenus[role] ?? []).filter((item) => route().has(item.route));
}

/** Short line under each role on the sign-up and profile pages. */
export const roleBlurbs = {
    household: 'Request pickups of your plastic waste from home.',
    collector: 'Collect plastic, weigh it and send batches to recyclers.',
    recycler: 'Receive batches, process them and sell material lots.',
    artisan: 'Turn recycled material into products and sell them.',
    buyer: 'Buy recycled material and products, and pay with MoMo.',
};
