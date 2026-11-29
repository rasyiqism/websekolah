export interface BannerItem {
    id: number;
    title: string;
    subtitle: string | null;
    image_path: string | null;
    button_text: string | null;
    button_link: string | null;
}

export interface PostItem {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    thumbnail: string | null;
    published_at: string;
    category?: { name: string } | null;
    author?: { name: string } | null;
}

export interface GalleryItem {
    id: number;
    title: string;
    slug: string;
    cover_image: string | null;
    description: string | null;
}

export interface AgendaItem {
    id: number;
    title: string;
    event_date: string;
    location: string | null;
    description: string | null;
}

export interface TestimonialItem {
    id: number;
    author_name: string;
    author_role: string;
    content: string;
}

export interface SchoolStat {
    label: string;
    value: string;
    sub?: string;
    icon?: any;
}

export interface QuickServiceItem {
    title: string;
    desc: string;
    href: string;
    icon: any;
    tag: string;
}
