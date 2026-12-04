// Developer 1: the menu for each role. Modules add their links here, not per page.
// Links whose route is not registered yet are hidden automatically.

export const roleMenus = {
    household: [
        { label: 'My pickups', route: 'household.collections.index' },
        { label: 'Community', route: 'community.index' },
        { label: 'Request a pickup', route: 'household.collections.create' },
        { label: 'Marketplace', route: 'marketplace.index' },
        { label: 'Messages', route: 'messages.index' },
    ],
    collector: [
        { label: 'Dashboard', route: 'collector.dashboard' },
        { label: 'Community', route: 'community.index' },
        { label: 'Collections', route: 'collector.records.index' },
        { label: 'Batches', route: 'collector.batches.index' },
    ],
    recycler: [
        { label: 'Dashboard', route: 'recycler.dashboard' },
        { label: 'Community', route: 'community.index' },
        { label: 'Incoming batches', route: 'recycler.batches.index' },
        { label: 'Processing', route: 'recycler.processing.index' },
        { label: 'Lots', route: 'lots.index' },
        { label: 'My listings', route: 'listings.index' },
        { label: 'Orders', route: 'orders.index' },
        { label: 'Messages', route: 'messages.index' },
    ],
    artisan: [
        { label: 'Dashboard', route: 'artisan.dashboard' },
        { label: 'Community', route: 'community.index' },
        { label: 'My listings', route: 'listings.index' },
        { label: 'Marketplace', route: 'marketplace.index' },
        { label: 'Orders', route: 'orders.index' },
        { label: 'Messages', route: 'messages.index' },
    ],
    buyer: [
        { label: 'Dashboard', route: 'buyer.dashboard' },
        { label: 'Community', route: 'community.index' },
        { label: 'Marketplace', route: 'marketplace.index' },
        { label: 'Orders', route: 'orders.index' },
        { label: 'Messages', route: 'messages.index' },
        { label: 'Complaints', route: 'complaints.index' },
    ],
    admin: [
        { label: 'Home', route: 'admin.home' },
        { label: 'Community', route: 'community.index' },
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

/** The page the Home tab opens for each role (the dashboard redirect lands here). */
export const roleHomes = {
    household: 'household.collections.index',
    collector: 'collector.dashboard',
    recycler: 'recycler.dashboard',
    artisan: 'artisan.dashboard',
    buyer: 'buyer.dashboard',
    admin: 'admin.home',
};

/**
 * What the green + button offers each role: the main things they create.
 * `params` are passed to route(). Missing routes are hidden.
 */
export const roleActions = {
    household: [
        { label: 'Request a pickup', detail: 'A collector comes to your door', route: 'household.collections.create', icon: 'truck' },
    ],
    collector: [
        { label: 'Record a drop-off', detail: 'Weigh and record plastic you collected', route: 'collector.records.create', icon: 'scale' },
        { label: 'Make a batch', detail: 'Group your records to send to a recycler', route: 'collector.batches.create', icon: 'box' },
    ],
    recycler: [
        { label: 'Record processing', detail: 'Washing, shredding or pelletising', route: 'recycler.processing.create', icon: 'factory' },
        { label: 'Sell material', detail: 'List flakes or pellets from your lots', route: 'listings.create', params: { type: 'raw_material' }, icon: 'tag' },
    ],
    artisan: [
        { label: 'List a product', detail: 'Show what you made and its journey', route: 'listings.create', params: { type: 'finished_product' }, icon: 'tag' },
        { label: 'Buy raw material', detail: 'Flakes and pellets from recyclers', route: 'marketplace.index', params: { type: 'raw_material' }, icon: 'bag' },
    ],
    buyer: [
        { label: 'Browse the marketplace', detail: 'Things made from recycled plastic', route: 'marketplace.index', icon: 'bag' },
    ],
    admin: [],
};

/** Actions for a role, keeping only routes that exist. */
export function actionsFor(role) {
    const shareStory = role === 'admin' ? [] : [storyAction];
    return [...(roleActions[role] ?? []), ...shareStory].filter((item) => route().has(item.route));
}

/** Everyone except admins can share a story from the + button. */
const storyAction = { label: 'Share a story', detail: 'Words or a photo, shown for 24 hours', route: 'stories.create', icon: 'share' };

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
    buyer: 'Buy products made from recycled plastic, and pay with MoMo.',
};
