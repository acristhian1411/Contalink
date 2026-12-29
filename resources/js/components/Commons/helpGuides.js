import { writable } from "svelte/store";

export const activeHelpGuides = writable([]);

const registrations = new Map();

function publishGuides() {
    activeHelpGuides.set(
        [...registrations.values()].map(({ guide }) => guide),
    );
}

export function registerHelpGuides(guides) {
    const token = Symbol("help-guides");
    for (const guide of guides) {
        registrations.set(guide.id, { token, guide });
    }
    publishGuides();

    return () => {
        for (const guide of guides) {
            if (registrations.get(guide.id)?.token === token) {
                registrations.delete(guide.id);
            }
        }
        publishGuides();
    };
}

export function helpGuideSeenKey(userId, guide) {
    return `contalink:help:${encodeURIComponent(userId)}:${encodeURIComponent(guide.id)}:v${encodeURIComponent(guide.version)}`;
}

export function hasSeenHelpGuide(userId, guide) {
    try {
        return localStorage.getItem(helpGuideSeenKey(userId, guide)) === "1";
    } catch {
        return false;
    }
}

export function markHelpGuideSeen(userId, guide) {
    try {
        localStorage.setItem(helpGuideSeenKey(userId, guide), "1");
    } catch {
        // Storage may be disabled; the guide remains available for this visit.
    }
}
