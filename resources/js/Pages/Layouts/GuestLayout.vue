<template>
  <div class="antialiased relative font-inter bg-lightwhite text-black text-sm font-normal overflow-x-hidden">
    <div
      class="min-h-screen flex flex-col sm:justify-center items-center pt-1 pb-0 sm:pt-0 bg-gray-100 dark:bg-gray-900"
    >
      <div>
        <Link href="/">
          <img
            :src="logo"
            alt="Medisafe Supply"
            class="w-40 mt-5 h-20 object-contain"
          />
        </Link>
      </div>

      <div class="w-full sm:max-w-lg mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
        <slot />
      </div>

      <footer class="flex items-center justify-center">
        <p class="p-4 text-xs text-black/40">
          © {{ year }} Medisafe Supply, All rights reserved.
        </p>
      </footer>
    </div>
  </div>
</template>

<script setup>
import { Link } from '@inertiajs/inertia-vue3'

// If your image is inside `/public/assets/images/logo.png`
const logo = '/assets/images/logo.png'

// Year for footer
const year = new Date().getFullYear()
</script>
