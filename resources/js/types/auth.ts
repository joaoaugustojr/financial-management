import type { UserData } from './generated';

export type Auth = {
    user: UserData;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
