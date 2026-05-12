export type UserRole = 'admin' | 'client';

export type Team = {
    id: number;
    name: string;
    slug: string;
    owner_id: number | null;
    profile_legal_name: string | null;
    profile_email: string | null;
    profile_phone: string | null;
    profile_address: string | null;
    created_at: string;
    updated_at: string;
};

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    role: UserRole;
    team_id: number | null;
    team?: Team | null;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    team: Team | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
