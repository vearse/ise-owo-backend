export const CUSTOMER_HERO_IMAGE =
    '/images/marketing/2150409981.jpg';

export const ARTISAN_HERO_IMAGE =
    '/images/marketing/93661ytwsfdg67.jpg';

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
    {
        stage: 'STAGE 2',
        title: 'Experience',
        body: '5+ completed jobs, or 4+ years in your trade with an admin-verified certification.',
        height: 'h-[180px]',
        theme: 'experience',
    },
    { stage: 'STAGE 3', title: 'Trusted', body: '50+ completed jobs and 4.0+ rating. Priority in search results.', height: 'h-[220px]', theme: 'secondary' },
    { stage: 'STAGE 4', title: 'Pro', body: 'Certified master with 150+ jobs, 4.5+ rating, and verified certifications.', height: 'h-[260px]', theme: 'brand' },
    { stage: 'STAGE 5', title: 'Elite', body: 'Top 1% of artisans. Exclusive corporate contracts and mentorship roles.', height: 'h-[300px]', theme: 'dark' },
] as const;

export const artisanTools = [
    { title: 'Digital Profile', body: 'Showcase your portfolio and collect verified reviews that build your brand.' },
    { title: 'Direct Chat', body: 'Communicate clearly with clients through our built-in secure messaging.' },
    { title: 'Earnings Dashboard', body: 'Track every Naira. See pending balances and request instant withdrawals.' },
    { title: 'Smart Scheduling', body: 'Manage your availability and never double-book a project again.' },
    { title: 'Fair Disputes', body: 'Our fair arbitration system ensures you are protected from fraudulent claims.' },
    { title: 'Performance Insights', body: 'See how many people viewed your profile and improve your ranking.' },
] as const;
