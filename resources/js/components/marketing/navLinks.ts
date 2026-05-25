export type NavLink = {
    href: string;
    label: string;
    match?: (path: string) => boolean;
};

export const publicNavLinks: NavLink[] = [
    { href: '/', label: 'Home', match: (path) => path === '/' },
    {
        href: '/services',
        label: 'For You',
        match: (path) => path === '/services' || path === '/for-you',
    },
    {
        href: '/services/list',
        label: 'Services',
        match: (path) => path === '/services/list',
    },
    { href: '/about', label: 'About & Safety', match: (path) => path === '/about' || path === '/code-of-conduct' },
];
