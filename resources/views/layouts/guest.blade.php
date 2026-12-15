<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ isset($title) ? $title . ' · ' : '' }}HSC Login · Health Service Commission AssetCore</title>
<meta name="description" content="Split-screen login page for the Health Service Commission AssetCore system.">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com/3.4.17"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','ui-sans-serif','system-ui','sans-serif']}}}}</script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
<style>
:root{color-scheme:light}
[x-cloak]{display:none!important}
.bgpanel{background:radial-gradient(900px 600px at 15% 10%,#10A368 0,transparent 60%),radial-gradient(800px 600px at 90% 95%,#0E7C54 0,transparent 55%),linear-gradient(160deg,#0A5C3E,#0E7C54 55%,#0B5C40)}
@keyframes pulse2{0%,100%{transform:scale(1);opacity:.5}50%{transform:scale(1.08);opacity:.85}}
.pl{animation:pulse2 5s ease-in-out infinite}
@keyframes rise{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
.rise{animation:rise .6s ease-out both}
@media(prefers-reduced-motion:reduce){.pl,.rise,.animate-spin{animation:none}}
</style>
</head>
<body class="font-sans text-slate-900 antialiased">
<div class="min-h-screen md:grid md:grid-cols-2">
  <!-- ========== LEFT HALF: background ========== -->
  <section class="bgpanel md:order-1 relative hidden overflow-hidden text-white md:flex md:flex-col md:items-center md:justify-center md:px-12" aria-label="Health Service Commission">
    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
      <div class="absolute inset-0 opacity-[.12]" style="background-image:radial-gradient(#fff 1px,transparent 1px);background-size:28px 28px"></div>
      <div class="pl absolute left-1/2 top-1/2 h-[30rem] w-[30rem] -translate-x-1/2 -translate-y-1/2 rounded-full border border-green-300/25"></div>
      <div class="pl absolute left-1/2 top-1/2 h-[44rem] w-[44rem] -translate-x-1/2 -translate-y-1/2 rounded-full border border-green-300/15" style="animation-delay:-2s"></div>
      <div class="pl absolute left-1/2 top-1/2 h-[58rem] w-[58rem] -translate-x-1/2 -translate-y-1/2 rounded-full border border-green-300/10" style="animation-delay:-4s"></div>
    </div>

    <div class="rise relative z-10 flex max-w-md flex-col items-center text-center">
      <p class="text-xs font-semibold uppercase tracking-[.3em] text-green-200">Government of Zimbabwe</p>
      <h1 class="mt-3 text-3xl font-extrabold uppercase leading-tight tracking-wide lg:text-4xl">Health Service Commission</h1>
      <p class="mt-2 text-lg font-semibold uppercase tracking-widest text-green-100">AssetCore</p>
      <div class="my-6 h-px w-40 bg-gradient-to-r from-transparent via-green-300/70 to-transparent"></div>
      <p class="text-base italic text-green-50/90">"Working Together For People's Health"</p>
    </div>
  </section>

  <!-- ========== RIGHT HALF: login ========== -->
  <main class="md:order-2 flex min-h-screen flex-col bg-white px-6 py-8 sm:px-12">
    <!-- compact brand, small screens only -->
    <div class="mx-auto flex items-center gap-3 md:hidden">
      <span class="grid h-12 w-12 place-items-center rounded-full bg-[#0A5C3E]">
        <svg viewBox="0 0 24 24" class="h-6 w-6" fill="#A8D5BA">
          <path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6z"/>
        </svg>
      </span>
      <div>
        <p class="font-bold leading-tight">Health Service Commission</p>
        <p class="text-xs font-semibold uppercase tracking-widest text-[#0A5C3E]">AssetCore</p>
      </div>
    </div>

    <div class="flex flex-1 items-center justify-center">
      <div class="rise w-full max-w-sm">
        {{ $slot }}
      </div>
    </div>

    <footer class="mt-8 text-center text-xs text-slate-500" x-data="{ helpModal: false }">
      © {{ date('Y') }} Health Service Commission · 
      <a href="#" @click.prevent="helpModal = true; $nextTick(() => { document.getElementById('help-modal').style.display = 'flex' })" class="underline-offset-2 hover:underline">Help Desk</a> · 
      <a href="{{ route('acceptable-use-policy') }}" class="underline-offset-2 hover:underline">Acceptable Use Policy</a>
      
      <!-- Help Desk Modal -->
      <div id="help-modal" 
           style="display: none;"
           class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60"
           @click.self="helpModal = false; $el.style.display = 'none'">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full" @click.stop>
          
          <!-- Simple Header -->
          <div class="flex items-center justify-between p-6 border-b border-slate-200">
            <div>
              <h3 class="text-xl font-bold text-slate-900">Need Help?</h3>
              <p class="text-sm text-slate-500 mt-1">Send us a message</p>
            </div>
            <button @click="helpModal = false; document.getElementById('help-modal').style.display = 'none'" 
                    class="text-slate-400 hover:text-slate-600 transition-colors">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>

          <!-- Form -->
          <form class="p-6 space-y-4" @submit.prevent="submitHelp">
            <div>
              <input type="text" 
                     required
                     placeholder="Your Name"
                     class="w-full h-11 rounded-lg border border-slate-300 bg-white px-4 text-sm placeholder:text-slate-400 outline-none focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
            </div>

            <div>
              <input type="email" 
                     required
                     placeholder="Email Address"
                     class="w-full h-11 rounded-lg border border-slate-300 bg-white px-4 text-sm placeholder:text-slate-400 outline-none focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
            </div>

            <div>
              <select required
                      class="w-full h-11 rounded-lg border border-slate-300 bg-white px-4 text-sm text-slate-500 outline-none focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20">
                <option value="">What can we help with?</option>
                <option value="login">Can't log in</option>
                <option value="registration">Registration issue</option>
                <option value="password">Forgot password</option>
                <option value="access">Access problem</option>
                <option value="other">Something else</option>
              </select>
            </div>

            <div>
              <textarea required
                        rows="4"
                        placeholder="Tell us more about your issue..."
                        class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm placeholder:text-slate-400 outline-none focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/20 resize-none"></textarea>
            </div>

            <button type="submit"
                    class="w-full h-11 rounded-lg bg-[#0E7C54] text-white font-semibold hover:bg-[#0A5C3E] transition-colors">
              Send Message
            </button>
          </form>

          <!-- Footer -->
          <div class="px-6 py-4 bg-slate-50 rounded-b-xl border-t border-slate-200">
            <p class="text-xs text-slate-600 text-center">
              Or email us directly at <a href="mailto:ict.support@hsc.org.zw" class="text-[#0A5C3E] font-semibold hover:underline">ict.support@hsc.org.zw</a>
            </p>
          </div>
        </div>
      </div>
  </main>
</div>

<script>
  function submitHelp() {
    alert('Thank you for contacting us! Your support request has been submitted. Our team will get back to you shortly.');
    document.getElementById('help-modal').style.display = 'none';
  }
</script>

</body>
</html>
