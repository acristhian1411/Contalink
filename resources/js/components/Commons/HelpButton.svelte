<script>
    import { onDestroy, onMount } from "svelte";
    import {
        activeHelpGuides,
        hasSeenHelpGuide,
        markHelpGuideSeen,
    } from "./helpGuides.js";
    import { sidebarOpen } from "./sidebar.js";

    export let userId;
    export let testId = "help-button";

    let guides = [];
    let menuOpen = false;
    let message = "";
    let root;
    let currentDriver;
    let activeGuideId;
    let autoStartedKey;
    let unsubscribeGuides;
    let runSequence = 0;

    function closeMenuOnOutsideClick(event) {
        if (root && !root.contains(event.target)) menuOpen = false;
    }

    async function runGuide(guide, automatic = false) {
        if (!userId || !guide) return;
        const runId = ++runSequence;
        message = "";
        menuOpen = false;
        if (automatic && window.matchMedia("(max-width: 639px)").matches) {
            sidebarOpen.set(false);
        }

        const steps = guide.steps.filter((step) => {
            const element =
                typeof step.element === "string"
                    ? document.querySelector(step.element)
                    : step.element;
            return element?.isConnected && element.getClientRects().length > 0;
        });

        if (!steps.length) {
            if (!automatic) message = "Los elementos de esta ayuda no están disponibles en esta vista.";
            return;
        }

        currentDriver?.destroy();
        activeGuideId = guide.id;
        const activeUserId = userId;

        try {
            const [{ driver }] = await Promise.all([
                import("driver.js"),
                import("driver.js/dist/driver.css"),
            ]);
            if (runId !== runSequence) return;

            currentDriver = driver({
                showProgress: true,
                progressText: "{{current}} de {{total}}",
                nextBtnText: "Siguiente",
                prevBtnText: "Anterior",
                doneBtnText: "Finalizar",
                closeBtnLabel: "Cerrar recorrido",
                popoverClass: "contalink-help-popover",
                smoothScroll: true,
                skipMissingElement: true,
                steps,
                onDestroyed: (_element, _step, { reason }) => {
                    if (["done", "close", "escape", "overlay"].includes(reason)) {
                        markHelpGuideSeen(activeUserId, guide);
                    }
                    if (activeGuideId === guide.id) {
                        currentDriver = undefined;
                        activeGuideId = undefined;
                    }
                },
            });
            currentDriver.drive();
        } catch (error) {
            currentDriver = undefined;
            activeGuideId = undefined;
            message = "No se pudo cargar la ayuda. Inténtalo nuevamente.";
            console.error("No se pudo iniciar el recorrido de ayuda.", error);
            if (automatic) autoStartedKey = undefined;
        }
    }

    function handleHelpClick() {
        message = "";
        if (!guides.length) {
            menuOpen = false;
            message = "No hay ayudas disponibles para esta página.";
            return;
        }
        if (guides.length === 1) {
            runGuide(guides[0]);
            return;
        }
        menuOpen = !menuOpen;
    }

    function syncGuides(nextGuides) {
        guides = nextGuides;
        message = "";
        menuOpen = false;

        if (activeGuideId && !guides.some((guide) => guide.id === activeGuideId)) {
            runSequence++;
            currentDriver?.destroy();
            currentDriver = undefined;
            activeGuideId = undefined;
        }

        const firstRunGuide = guides.find((guide) => guide.autoStart);
        if (!userId || !firstRunGuide) {
            autoStartedKey = undefined;
            return;
        }

        const key = `${userId}:${firstRunGuide.id}:v${firstRunGuide.version}`;
        if (autoStartedKey === key) return;
        autoStartedKey = key;
        if (!hasSeenHelpGuide(userId, firstRunGuide)) {
            runGuide(firstRunGuide, true);
        }
    }

    function handleKeydown(event) {
        if (event.key === "Escape") {
            menuOpen = false;
            message = "";
        }
    }

    onMount(() => {
        unsubscribeGuides = activeHelpGuides.subscribe(syncGuides);
        document.addEventListener("click", closeMenuOnOutsideClick);
        document.addEventListener("keydown", handleKeydown);
    });

    onDestroy(() => {
        runSequence++;
        unsubscribeGuides?.();
        document.removeEventListener("click", closeMenuOnOutsideClick);
        document.removeEventListener("keydown", handleKeydown);
        currentDriver?.destroy();
    });
</script>

<div class="relative" bind:this={root} data-testid="help-menu">
    <button
        class="btn btn-ghost btn-sm min-h-11"
        type="button"
        aria-label="Ayuda"
        aria-expanded={menuOpen}
        aria-haspopup={guides.length > 1 ? "menu" : undefined}
        aria-controls={menuOpen && guides.length > 1 ? "page-help-options" : undefined}
        data-testid={testId}
        on:click={handleHelpClick}
    >
        Ayuda
    </button>

    {#if menuOpen && guides.length > 1}
        <div
            id="page-help-options"
            class="absolute right-0 top-full z-[60] mt-2 min-w-56 rounded-box border border-base-300 bg-base-100 p-2 shadow-xl"
            role="menu"
        >
            {#each guides as guide (guide.id)}
                <button
                    class="btn btn-ghost btn-sm w-full justify-start"
                    type="button"
                    role="menuitem"
                    on:click={() => runGuide(guide)}
                >
                    {guide.title}
                </button>
            {/each}
        </div>
    {/if}

    {#if message}
        <p
            class="absolute right-0 top-full z-[60] mt-2 w-64 rounded-box border border-base-300 bg-base-100 p-3 text-sm shadow-xl"
            role="status"
            data-testid="help-message"
        >
            {message}
        </p>
    {/if}
</div>
