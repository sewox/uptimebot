export interface User {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    role?: string;
    two_factor_confirmed_at?: string | null;
    locale?: string | null;
    email_verified_at?: string | null;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User | null;
    };
    flash: {
        success?: string | null;
        error?: string | null;
    };
    appName: string;
    appVersion: string;
    preferences: Record<string, unknown>;
    apiTokenPlain?: string | null;
    twoFactorSecret?: string | null;
    twoFactorRecoveryCodes?: string[] | null;
    agentTokenPlain?: string | null;
    locale: string;
    availableLocales: string[];
};

export type MonitorStatus = 'up' | 'down' | 'pending';

export type MonitorType = 'http' | 'keyword' | 'port' | 'ssl' | 'heartbeat' | 'dns' | 'domain';

export interface MaintenanceInfo {
    id: number;
    title: string;
    description: string | null;
    starts_at: string | null;
    ends_at: string | null;
}

export interface MaintenanceWindow {
    id: number;
    title: string;
    description: string | null;
    starts_at: string | null;
    ends_at: string | null;
    status: 'active' | 'upcoming' | 'finished';
    status_label: string;
    monitor: {
        id: number;
        name: string;
        project: ProjectRef | null;
    };
}

export interface DailyStat {
    date: string;
    uptime: number | null;
    avg_response_time_ms: number | null;
    total_checks: number;
    successful_checks: number;
    downtime_seconds: number;
}

export interface ProjectRef {
    id: number;
    name: string;
    slug?: string;
    color: string;
}

export interface Monitor {
    id: number;
    name: string;
    type: MonitorType;
    type_label: string;
    url: string;
    display_target: string;
    status: MonitorStatus;
    status_label: string;
    in_maintenance: boolean;
    maintenance: MaintenanceInfo | null;
    is_active: boolean;
    interval_seconds: number;
    timeout_seconds: number;
    last_checked_at: string | null;
    last_status_code: number | null;
    last_response_time_ms: number | null;
    last_error: string | null;
    uptime_today: number | null;
    uptime_30d: number | null;
    daily: DailyStat[];
    project: ProjectRef | null;
    tags: { id: number; name: string }[];
    regions?: string[];
    docker_endpoint?: string | null;
    docker_container?: string | null;
    docker_expected_status?: string;
    component_override_status?: string | null;
    component_override_message?: string | null;
    uptime_7d?: number | null;
    uptime_90d?: number | null;
    headers?: Record<string, string> | null;
    auth_type?: 'none' | 'basic' | 'bearer' | null;
    auth_username?: string | null;
    auth_password?: string | null;
    post_body?: Array<Record<string, unknown>> | null;
    max_response_time_ms?: number | null;
    expected_body?: string | null;
    expected_body_regex?: string | null;
    dns_record_type?: string;
    expected_dns_value?: string | null;
    domain_expires_at?: string | null;
    domain_expiry_threshold_days?: number;
    expected_response_headers?: { name: string; value: string }[];
    json_path?: string | null;
    json_expected?: string | null;
}

export interface MonitorDetail extends Monitor {
    method: string;
    expected_status_code: number;
    keyword: string | null;
    keyword_case_sensitive: boolean;
    port: number | null;
    failure_threshold: number;
    recovery_threshold: number;
    verify_ssl: boolean;
    follow_redirects: boolean;
    ssl_expiry_threshold_days: number;
    ssl_expires_at: string | null;
    ssl_issuer: string | null;
    heartbeat_url: string | null;
    headers?: Record<string, string> | null;
    auth_type?: 'none' | 'basic' | 'bearer' | null;
    auth_username?: string | null;
    auth_password?: string | null;
    post_body?: Array<Record<string, unknown>> | null;
    max_response_time_ms?: number | null;
    expected_body?: string | null;
    expected_body_regex?: string | null;
    last_ping_at: string | null;
    heartbeat_grace_seconds: number;
    consecutive_failures: number;
    consecutive_successes: number;
    next_check_at: string | null;
    maintenance_windows: MaintenanceWindow[];
    channels: Array<{
        id: number;
        name: string;
        type: string;
        type_label: string;
    }>;
    sla_percentage?: number | null;
    sla_breach?: boolean | null;
}

export type IncidentUpdateStatus =
    | 'investigating'
    | 'identified'
    | 'monitoring'
    | 'resolved';

export interface IncidentUpdate {
    id: number;
    status: IncidentUpdateStatus;
    status_label: string;
    tone: string;
    body: string;
    is_public: boolean;
    user_name: string | null;
    created_at: string | null;
}

export interface Incident {
    id: number;
    status: 'open' | 'resolved';
    status_label: string;
    cause: string | null;
    message: string | null;
    started_at: string | null;
    resolved_at: string | null;
    duration_seconds: number | null;
    acknowledged_at?: string | null;
    acknowledged_by_name?: string | null;
    assigned_to?: number | null;
    assignee_name?: string | null;
    snoozed_until?: string | null;
    last_reminded_at?: string | null;
    updates: IncidentUpdate[];
    monitor: {
        id: number;
        name: string;
        display_target: string;
        status: MonitorStatus;
        project: ProjectRef | null;
    } | null;
}

export interface Project {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    color: string;
    monitors_count?: number;
    down_count?: number;
    paused_count?: number;
    uptime_30d?: number | null;
}

export interface NotificationChannel {
    id: number;
    name: string;
    type: 'email' | 'telegram' | 'webhook' | 'slack' | 'discord' | 'ntfy' | 'teams' | 'pushover';
    type_label: string;
    summary: string;
    is_active: boolean;
    monitors_count?: number;
    config?: Record<string, string | null>;
}

export interface StatusPage {
    id: number;
    name: string;
    slug: string;
    headline: string | null;
    description: string | null;
    accent_color: string;
    is_published: boolean;
    visibility: string;
    logo_url?: string | null;
    support_url?: string | null;
    announcement?: string | null;
    footer_text?: string | null;
    show_uptime_bars?: boolean;
    show_incident_history?: boolean;
    show_maintenance?: boolean;
    show_subscribe_form?: boolean;
    show_powered_by?: boolean;
    custom_css?: string | null;
    custom_domain?: string | null;
    custom_domain_verified?: boolean;
    monitors_count?: number;
    subscribers_count?: number;
    public_url?: string;
    monitors?: number[];
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
    prev_page_url?: string | null;
    next_page_url?: string | null;
}

