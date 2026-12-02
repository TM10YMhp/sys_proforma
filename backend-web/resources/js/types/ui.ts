export type Appearance = 'light' | 'dark' | 'system';
export type ResolvedAppearance = 'light' | 'dark';

export type AppVariant = 'header' | 'sidebar';

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};

export type SortDirection = 'asc' | 'desc';

export type Sort = {
    field: string;
    direction: SortDirection;
};

export type SortOption = {
    value: string;
    label: string;
};
