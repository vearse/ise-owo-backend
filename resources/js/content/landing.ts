import type { LucideIcon } from 'lucide-react';
import {
    Baby,
    Brush,
    Car,
    ChefHat,
    Hammer,
    Paintbrush,
    Shirt,
    Snowflake,
    Wrench,
    Zap,
} from 'lucide-react';

export const BRAND_HERO_IMAGE =
    '/images/ise-owo-introduction.png';
export const HERO_IMAGE =
    'https://lh3.googleusercontent.com/aida-public/AB6AXuAMlY15A31c5jyJSB4zqOlNTRAbMFf25MQNNLkR0ONY6MT48GtdcequyvWaSyiiG5Hgle8TJ71doWKoYZvZAQ4F1AP8fH2JmV7P-cJNu3cyby48lgIh7rqvPjThJoUJi23mdq6evjIj93eqJg6ekswndHDOShRMKRrhRv4iO-HzbJAC7XAHzTD4JAIQMubnRhuzBhuaUb69pEZPSIcuciO_ISXl6eGBKFB6T4hYUGrdfYjigQ9O-j_zWkwDiK8ry5CF0KbpR1lQ5AO-';

export const trustStats = [
    { value: '500+', label: 'Vetted Artisans' },
    { value: '10,000+', label: 'Jobs Completed' },
    { value: '4.8 ★', label: 'Customer Rating' },
    { value: '24/7', label: 'Support Ready' },
] as const;

export type ServiceCard = {
    name: string;
    blurb: string;
    icon: LucideIcon;
};

export const landingServices: ServiceCard[] = [
    { name: 'Cleaning', blurb: 'Home, office & post-event deep cleaning.', icon: Brush },
    { name: 'Cooking', blurb: 'Daily cook & specialized meal prep.', icon: ChefHat },
    { name: 'Electrical', blurb: 'Wiring, generator servicing & repairs.', icon: Zap },
    { name: 'Plumbing', blurb: 'Pipes, drains & full sanitary installs.', icon: Wrench },
    { name: 'Carpentry', blurb: 'Furniture assembly & custom woodwork.', icon: Hammer },
    { name: 'AC & Appliances', blurb: 'Install, service & fridge repairs.', icon: Snowflake },
    { name: 'Painting & Tiling', blurb: 'Walls, floors & decorative finishing.', icon: Paintbrush },
    { name: 'Car washing', blurb: 'At your doorstep.', icon: Car },
    { name: 'Laundry', blurb: 'Wash & iron at home.', icon: Shirt },
    { name: 'Babysitting', blurb: 'Verified childcare.', icon: Baby },
];

export const customerSteps = [
    { step: '1', title: 'Pick a service', body: 'Select from our wide list of verified artisan categories.' },
    { step: '2', title: 'Get matched', body: "We'll connect you with a top-rated pro in your area instantly." },
    { step: '3', title: 'Sit back & relax', body: 'The artisan arrives, does the job, and you pay securely.' },
] as const;

export const artisanSteps = [
    { step: '1', title: 'Register & Verify', body: 'Join our platform and complete our identity verification process.' },
    { step: '2', title: 'Receive Jobs', body: 'Get notified of job requests matching your skills and location.' },
    { step: '3', title: 'Grow your income', body: 'Get paid on time and build a reputation with positive reviews.' },
] as const;

export const whyFeatures = [
    { value: '24/7', label: 'Support', sub: 'Human customer care whenever you need it.' },
    { value: 'Verified', label: 'Artisans', sub: 'Background and identity checked for safety.' },
    { value: 'Simple', label: 'Booking', sub: 'App, Web or WhatsApp. Your choice.' },
    { value: 'Lagos+', label: 'Coverage', sub: 'Rapidly expanding to cities across Nigeria.' },
] as const;

export const testimonials = [
    {
        quote: 'The AC repairman was professional and actually showed up on time. Booking through the app was so much better than asking neighbors for numbers.',
        name: 'Chidi O.',
        location: 'Lekki, Lagos',
        avatar: 'https://lh3.googleusercontent.com/aida-public/AB6AXuAiDzt-nZMV3Jo3fAFnOEcKNHoK6SsM61pxLhFWVdnetvC8WeuWiQhanOaiisMr4rDi4aqyjPnvifD-vjIxg-fwK65-hvlMar8_yfkWk0qugrCMvQtNsoEddK0DYuC0_nt0nUnFb3eiZvf93jiyUa2SLjjt3jbN_MP-zkNsEnKuTdppN4tUYmFOcPqboQA53nhDSqCLpHW9X2koguH7MPE5KpaEGkg7aCfG9jYthf2-NwAAc8_uUo7msEiycU-hSW1ym8sQ77QTp-DS',
    },
    {
        quote: 'I found a reliable cook for my weekly meal prep within 10 minutes. The pricing was transparent and the service was top-notch.',
        name: 'Amaka E.',
        location: 'Ikeja, Lagos',
        avatar: 'https://lh3.googleusercontent.com/aida-public/AB6AXuCsvqh5B8McFigenc0N0etpIOC8yDANoFRuk4DspLXaozeJne-BkLnvhQuIxSU1lhlSD5ftOg8_tXYlw8Kaf3t7Vj4ZDGcCLTsR4139DuMMX7xIk08l4lVjc9s2cLlBHjV3zXKZ529QLXT0JZoT0E3UpFB1b4l0gCuEg26Yf5gG2PhypaJNHavPgXyxznDmNwZsiEe4YDN2HDE_kIRmECLbzi-nqDXLbIIer9slslqhTtUEp9X2N-U0qurXfC05qMm_YeyUqQeBYSfy',
    },
    {
        quote: 'As a plumber, Ise Owo has helped me find steady work without chasing clients. The verification process gives my customers peace of mind.',
        name: 'Tunde W.',
        location: 'Yaba, Lagos',
        avatar: 'https://lh3.googleusercontent.com/aida-public/AB6AXuClgNlLDcUPXdgZ4prkVYrgxzJ0QpDQBw0SUefHDajSxXZVIMZSoPQ3Co7IRuJvzrPN-VJq9rH6Czxa_Xq4GarGbZbvpItILOvL2j95pIfbW6nRgZAN1wZ1yryZ6VWL2m08BAThWbgRYd9sdse7KojKWH2D-t-LYZxNnKBnh-A2TvWhbcehG7hFYCuEdXgP3fbo2RELXezleqCAU8GbbUphdhePpTpURqIWbvtKHKMsTWYk3kRPrQCQx2BacfN38q4LhSA1LdqJ2eUm',
    },
] as const;
