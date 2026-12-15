const uuidV4 = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;

export function assetDestination(payload, prefix) {
    const value = payload.trim();
    const uuid = value.startsWith(prefix) ? value.slice(prefix.length) : value;
    return uuidV4.test(uuid) ? prefix + uuid.toLowerCase() : null;
}
