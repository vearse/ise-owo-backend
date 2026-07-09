export const ADMIN_WHATSAPP_SUPPORT_MESSAGE =
    "Hello I'm from ISe Owo Support, We will like to assist you";

export function buildWhatsAppOutreachUrl(phone: string | null | undefined): string | null {
    if (!phone?.trim()) {
        return null;
    }

    const digits = phone.replace(/\D/g, '');
    if (!digits) {
        return null;
    }

    const text = encodeURIComponent(ADMIN_WHATSAPP_SUPPORT_MESSAGE);

    return `https://wa.me/${digits}?text=${text}`;
}
