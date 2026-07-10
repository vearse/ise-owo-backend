export type WhatsAppMessagePreset = {
    id: string;
    label: string;
    message: string;
};

export const ADMIN_WHATSAPP_GREETING_MESSAGE =
    "Hello, I'm from Ise Owo Support. We would like to assist you.";

export const ADMIN_WHATSAPP_PRESETS: WhatsAppMessagePreset[] = [
    {
        id: 'greeting',
        label: 'General support',
        message: ADMIN_WHATSAPP_GREETING_MESSAGE,
    },
    {
        id: 'follow_up',
        label: 'Account follow-up',
        message:
            "Hello from Ise Owo Support — we're reviewing your account and need a quick clarification from you. Please reply when you can.",
    },
    {
        id: 'complete_profile',
        label: 'Complete your profile',
        message:
            'Hello from Ise Owo Support — please complete the remaining steps on your profile in the app so we can approve your account.',
    },
];

const READINESS_STEP_LABELS: Record<string, string> = {
    profile_photo: 'upload a profile photo',
    bio: 'add a short bio',
    whatsapp: 'verify your WhatsApp number',
    nin_verified: 'complete NIN verification',
    service_selected: 'add at least one active service',
    preferred_service: 'choose a preferred catalog service',
    coverage_area: 'set your base coverage area',
};

export function buildWhatsAppOutreachUrl(
    phone: string | null | undefined,
    message: string = ADMIN_WHATSAPP_GREETING_MESSAGE,
): string | null {
    if (!phone?.trim()) {
        return null;
    }

    const digits = phone.replace(/\D/g, '');
    if (!digits) {
        return null;
    }

    const text = encodeURIComponent(message);

    return `https://wa.me/${digits}?text=${text}`;
}

export function missingReadinessStepLabels(steps: Record<string, boolean> | undefined): string[] {
    if (!steps) {
        return [];
    }

    return Object.entries(steps)
        .filter(([, done]) => !done)
        .map(([key]) => READINESS_STEP_LABELS[key] ?? key.replace(/_/g, ' '));
}

export function buildIncompleteDraftWhatsAppMessage(
    steps: Record<string, boolean> | undefined,
    completionPercent?: number | null,
    rejectionReason?: string | null,
): string {
    const missing = missingReadinessStepLabels(steps);
    const pct = completionPercent != null ? `${completionPercent}%` : 'incomplete';

    let message = `Hello from Ise Owo Support. Your artisan profile is ${pct} complete and has not been approved yet.`;

    if (missing.length > 0) {
        message += ` Please complete: ${missing.join(', ')}.`;
    } else {
        message += ' Please finish the remaining onboarding steps in the app and submit for review.';
    }

    if (rejectionReason?.trim()) {
        message += ` Note from our team: ${rejectionReason.trim()}`;
    }

    message += ' Reply here if you need help.';

    return message;
}

export function verificationWhatsAppPresets(
    steps: Record<string, boolean> | undefined,
    completionPercent?: number | null,
    rejectionReason?: string | null,
): WhatsAppMessagePreset[] {
    const incompleteMessage = buildIncompleteDraftWhatsAppMessage(steps, completionPercent, rejectionReason);

    return [
        ADMIN_WHATSAPP_PRESETS[0],
        {
            id: 'incomplete_steps',
            label: 'What is left to do',
            message: incompleteMessage,
        },
        {
            id: 'not_approved',
            label: 'Why not approved yet',
            message: rejectionReason?.trim()
                ? `Hello from Ise Owo Support. Your artisan account is not approved yet because: ${rejectionReason.trim()}. Please update your profile and resubmit when ready.`
                : `Hello from Ise Owo Support. Your artisan account is not approved yet because your profile is still incomplete (${completionPercent ?? 0}% done). Please complete onboarding in the app and submit for review.`,
        },
    ];
}

/** @deprecated Use ADMIN_WHATSAPP_GREETING_MESSAGE */
export const ADMIN_WHATSAPP_SUPPORT_MESSAGE = ADMIN_WHATSAPP_GREETING_MESSAGE;
