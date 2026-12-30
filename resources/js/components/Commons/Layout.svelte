<script>
    import { onMount } from 'svelte';
    import Sidebar from './Sidebar.svelte';
    import Headers from './Headers.svelte';
	import Login from '../../Pages/Login/index.svelte';
    import { sidebarOpen } from './sidebar.js';
	
	export let user;
	onMount(() => {
		const mobile = window.matchMedia('(max-width: 639px)');
		const closeOnMobile = (event) => {
			if (event.matches) sidebarOpen.set(false);
		};

		closeOnMobile(mobile);
		mobile.addEventListener('change', closeOnMobile);
		return () => mobile.removeEventListener('change', closeOnMobile);
	});

</script>
<svelte:head>
    <title>Inicio</title>
</svelte:head>
{#if user}
    <Headers user={user} userId={user?.id}/>
	<Sidebar user={user}/>
	<div class={`p-2 transition-all sm:p-4 ${$sidebarOpen ? 'sm:ml-64' : 'ml-0'}`}>
		<div class="mt-14 rounded-lg border-0 p-2 dark:border-gray-700 sm:p-4">
			<slot />
		</div>
	</div>
{:else}
	<Headers user={user} userId={user?.id}/>
	<div class={`p-2 transition-all sm:p-4 ${$sidebarOpen ? 'sm:ml-64' : 'ml-0'}`}>
		<div class="mt-14 rounded-lg border-0 p-2 dark:border-gray-700 sm:p-4">
			<Login />
		</div>
		
	</div>
{/if}
