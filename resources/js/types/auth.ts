export type User = {
    id: number;
    name: string;
    email: string;
    status: 'active' | 'inactive';
    last_login_at: string | null;
};

export type Auth = {
    user: User;
    roles: string[];
    /** URL of the user's role dashboard. */
    home: string;
    /** Permission name to whether the user holds it. */
    can: Record<string, boolean>;
};
