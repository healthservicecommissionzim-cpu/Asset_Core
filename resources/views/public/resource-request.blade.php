<x-simple-layout>
  <div x-data="{ 
    showDropdown: false,
    selectedItems: [],
    options: [
      { value: 'fuel', label: 'Fuel' },
      { value: 'stationery', label: 'Stationery' },
      { value: 'vehicle', label: 'Vehicle' },
      { value: 'assets', label: 'Assets' },
      { value: 'provisions_monthly', label: 'Provisions (Monthly)' },
      { value: 'provisions_meetings', label: 'Provisions (Meetings)' }
    ],
    toggleItem(value) {
      const index = this.selectedItems.indexOf(value);
      if (index > -1) {
        this.selectedItems.splice(index, 1);
      } else {
        this.selectedItems.push(value);
      }
    },
    isSelected(value) {
      return this.selectedItems.includes(value);
    },
    getSelectedLabels() {
      if (this.selectedItems.length === 0) return 'Select resource types';
      return this.selectedItems.map(val => 
        this.options.find(opt => opt.value === val).label
      ).join(', ');
    }
  }" 
  @click.away="showDropdown = false">
    
    <!-- Back to Home Button -->
    <div class="mb-4">
      <a href="{{ route('login') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-[#0A5C3E] hover:text-[#0E7C54] transition-colors">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
        </svg>
        Back to Home
      </a>
    </div>

    <!-- Logo -->
    <div class="flex justify-center mb-4">
      @if(file_exists(public_path('images/hsc-logo.png')))
        <img src="{{ asset('images/hsc-logo.png') }}" class="h-14 w-14 object-contain" alt="HSC Logo">
      @else
        <svg viewBox="0 0 64 64" class="h-14 w-14" fill="none">
          <circle cx="32" cy="32" r="29" stroke="#0A5C3E" stroke-width="2.5"/>
          <path d="M26 12h12v14h14v12H38v14H26V38H12V26h14z" fill="#10A368"/>
          <path d="M14 33h9l3-6 5 12 4-9 2 3h13" stroke="#f0fff4" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      @endif
    </div>

    <!-- Title -->
    <h2 class="text-lg font-bold text-slate-900 text-center mb-5">Request a Resource</h2>

    <!-- Multi-select Dropdown with Checkboxes -->
    <div class="relative mb-5">
      <!-- Dropdown Button -->
      <button type="button" 
              @click="showDropdown = !showDropdown"
              class="w-full h-11 rounded-lg border-2 border-slate-200 bg-white px-3 text-sm text-left outline-none transition-all focus:border-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/10 flex items-center justify-between hover:border-[#0E7C54]"
              :class="selectedItems.length === 0 ? 'text-slate-400' : 'text-slate-900'">
        <span x-text="getSelectedLabels()" class="truncate">Select resource types</span>
        <svg class="w-4 h-4 text-slate-400 transition-transform flex-shrink-0 ml-2" :class="showDropdown ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
      </button>

      <!-- Dropdown Menu -->
      <div x-show="showDropdown" 
           x-transition:enter="transition ease-out duration-100"
           x-transition:enter-start="transform opacity-0 scale-95"
           x-transition:enter-end="transform opacity-100 scale-100"
           x-transition:leave="transition ease-in duration-75"
           x-transition:leave-start="transform opacity-100 scale-100"
           x-transition:leave-end="transform opacity-0 scale-95"
           class="absolute z-10 mt-2 w-full rounded-lg border-2 border-slate-200 bg-white shadow-xl"
           style="display: none;">
        <div class="py-1">
          <template x-for="option in options" :key="option.value">
            <label class="flex items-center px-3 py-2 hover:bg-slate-50 cursor-pointer transition-colors">
              <input type="checkbox" 
                     :value="option.value"
                     @change="toggleItem(option.value)"
                     :checked="isSelected(option.value)"
                     class="h-3.5 w-3.5 rounded border-slate-300 text-[#0E7C54] focus:ring-2 focus:ring-[#0E7C54]/30 cursor-pointer">
              <span class="ml-2.5 text-sm text-slate-700" x-text="option.label"></span>
            </label>
          </template>
        </div>
      </div>
    </div>

    <!-- Continue Button -->
    <button type="button"
            @click="if(selectedItems.length > 0) { alert('Selected: ' + getSelectedLabels()); } else { alert('Please select at least one resource type'); }"
            :disabled="selectedItems.length === 0"
            class="w-full h-11 rounded-lg bg-[#0E7C54] px-4 text-sm font-semibold text-white shadow-md shadow-[#0E7C54]/25 transition-all hover:bg-[#0A5C3E] hover:shadow-lg hover:shadow-[#0E7C54]/30 hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#10A368]/40 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-y-0 disabled:hover:bg-[#0E7C54]">
      Continue
    </button>

  </div>
</x-simple-layout>
