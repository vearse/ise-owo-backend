export const CUSTOMER_HERO_IMAGE =
    'https://lh3.googleusercontent.com/aida-public/AB6AXuD8X0o2ixwx1aNDsJlP0BAcLGkrgcNuFI_xXrQFnDVZ74vLc0NxhCA-nwnB-yqSTEhqW47wWE3516HBfazpx591-ejKj9fcwm3rg8E1WSIwJ0O6C-b0wi_2JV9lYtKIza9hS6tD-pY7TyEgZLDshmrcJO_NjL2r0nA5r5cSwh47sdFA9XwPASKOEvCOacx8bx2mDm8GP6sHWfv1DpUknWUHQh4_INrtm3cFQ-VlEyothiRvYueAD5sSpe6-jnWW-cAUG663_0n_CFpE';

export const ARTISAN_HERO_IMAGE =
    'https://lh3.googleusercontent.com/aida-public/AB6AXuAC-df0oHtZbsehsLWYsCbcvnUXQknTul0OFZUdKLwPKSZyaTkNnAUhNxGvcR0OegDGRp3B-MKXdDy9RDZIZdN8WvDtg6f74Kbpc4yV6rUOkiuvtMW-rMfc77X4I57YYV_4BgItaWxqozV0Mxj9z1AfmB2xt7DaFL0ik9G5phGv5sO0FEGBGM0zyIdPBZFHdrvWBPdNt4LG9DBxmqWxtC6eBHJXcUqGeYvjOEMJu6Uw_S5c9d6B7Jx9XlWv3cmGvdhal36NVh994S2z';

export const popularServices = [
    'Cleaning',
    'Electrical',
    'Plumbing',
    'Tailoring',
    'Carpentry',
    'Makeup Artistry',
    'Appliance Repair',
] as const;

export const customerTestimonials = [
    {
        initials: 'OA',
        name: 'Oluwatobi Adeyemi',
        location: 'Lekki, Lagos',
        quote: 'I needed an emergency electrician at 8 PM. Found Kunle on Ise Owo, he was at my house in 30 minutes. The transparent pricing saved me from being overcharged. A total lifesaver!',
        bgClass: 'bg-brand-light text-brand-dark',
    },
    {
        initials: 'CN',
        name: 'Chidi Nwosu',
        location: 'Enugu City',
        quote: 'The quality of the tailor I found here was bespoke level. I appreciate the escrow system; it gave me the peace of mind to pay for my traditional wedding outfit upfront.',
        bgClass: 'bg-brand-light text-brand-dark',
    },
] as const;

export const artisanTestimonials = [
    {
        initials: 'KA',
        name: 'Kunle Afolayan',
        location: 'Master Electrician, Lagos',
        quote: "I used to walk around neighborhoods looking for work. Now, I wake up to bookings on my phone. My income has tripled since joining Ise Owo, and I've even hired an apprentice.",
        bgClass: 'bg-brand-light text-brand-dark',
    },
    {
        initials: 'MB',
        name: 'Mary Balogun',
        location: 'Interior Decorator, Abuja',
        quote: 'What I love most is the respect. Customers here value quality. The payment protection means I can focus on my creative work without worrying if the client will pay.',
        bgClass: 'bg-secondary/30 text-brand-dark',
    },
] as const;

export const careerLadder = [
    { stage: 'STAGE 1', title: 'Starter', body: 'Verified profile and access to local service requests.', height: 'h-auto', theme: 'surface' },
    { stage: 'STAGE 2', title: 'Trusted', body: '10+ completed jobs. Priority in search results.', height: 'h-[220px]', theme: 'secondary' },
    { stage: 'STAGE 3', title: 'Pro', body: 'Certified Master. Guaranteed weekly bookings and bonus payouts.', height: 'h-[260px]', theme: 'brand' },
    { stage: 'STAGE 4', title: 'Elite', body: 'Top 1% of Artisans. Exclusive corporate contracts and mentorship roles.', height: 'h-[300px]', theme: 'dark' },
] as const;

export const artisanTools = [
    { title: 'Digital Profile', body: 'Showcase your portfolio and collect verified reviews that build your brand.' },
    { title: 'Direct Chat', body: 'Communicate clearly with clients through our built-in secure messaging.' },
    { title: 'Earnings Dashboard', body: 'Track every Naira. See pending balances and request instant withdrawals.' },
    { title: 'Smart Scheduling', body: 'Manage your availability and never double-book a project again.' },
    { title: 'Fair Disputes', body: 'Our fair arbitration system ensures you are protected from fraudulent claims.' },
    { title: 'Performance Insights', body: 'See how many people viewed your profile and improve your ranking.' },
] as const;
