<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useSessionStore } from '@/stores/sessionStore';
import Navbar from '@/components/presentation/Navbar.vue';
import HeroSection from '@/components/presentation/HeroSection.vue';
import QuickReportSection from '@/components/presentation/QuickReportSection.vue';
import FooterSection from '@/components/presentation/FooterSection.vue';
import AuthDialog from '@/components/presentation/AuthDialog.vue';
import ProfileDialog from '@/components/presentation/ProfileDialog.vue';
import FullReportDialog from '@/components/presentation/FullReportDialog.vue';
import PriorityReportsSection from '@/Components/Reports/PriorityReportsSection.vue';
import ShowReportDialog from '@/Pages/Reports/Show.vue';
import ReportsIndex from '@/Pages/Reports/Index.vue';
import { Toaster, useToast } from '@/components/ui/toast';

const sessionStore = useSessionStore();
const { isAuthenticated, currentUser, toggleAuth, fetchUser } = sessionStore;
const { toast } = useToast();

onMounted(async () => {
  // Hydrate session from persistent Remember Me cookie or server session
  await fetchUser();
});

// Priority Report Details Dialog State (RF05)
const isPriorityShowOpen = ref(false);
const selectedPriorityReport = ref<any>(null);

function handlePriorityViewDetails(rep: any) {
  selectedPriorityReport.value = rep;
  isPriorityShowOpen.value = true;
}

function handlePriorityVoted(payload: any) {
  if (selectedPriorityReport.value && payload?.report && selectedPriorityReport.value.id === payload.report.id) {
    selectedPriorityReport.value = {
      ...selectedPriorityReport.value,
      ...payload.report,
    };
  }
}

// Modal States
const isAuthModalOpen = ref(false);
const authModalTab = ref<'login' | 'register'>('login');
const isProfileModalOpen = ref(false);

const isFullReportModalOpen = ref(false);
const draftReportData = ref<{ title: string; description: string }>({
  title: '',
  description: '',
});

// Draft saved while authenticating
const pendingDraft = ref<{ title: string; description: string } | null>(null);

function handleOpenLogin(tab: 'login' | 'register' = 'login') {
  authModalTab.value = tab;
  isAuthModalOpen.value = true;
}

function handleExploreClick() {
  const el = document.getElementById('relatos-comunitarios');
  if (el) {
    el.scrollIntoView({ behavior: 'smooth' });
  }
}

function handleReportClick() {
  const el = document.getElementById('novo-relato');
  if (el) {
    el.scrollIntoView({ behavior: 'smooth' });
  }
}

function handleSubmitDraft(draft: { title: string; description: string }) {
  if (isAuthenticated.value) {
    draftReportData.value = { ...draft };
    isFullReportModalOpen.value = true;
  } else {
    pendingDraft.value = { ...draft };
    authModalTab.value = 'register';
    isAuthModalOpen.value = true;
    toast({
      title: 'Quase lá!',
      description: 'Acesse como morador para que possamos validar e publicar sua denúncia.',
      variant: 'default',
    });
  }
}

function handleAuthSuccess() {
  // Check if there was a pending draft to open
  if (pendingDraft.value) {
    draftReportData.value = { ...pendingDraft.value };
    pendingDraft.value = null;
    isFullReportModalOpen.value = true;
  }
}

function handleFullReportSubmit() {
  draftReportData.value = { title: '', description: '' };
  handleExploreClick();
}
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900 flex flex-col font-sans selection:bg-amber-400 selection:text-slate-950">
    <!-- Navigation Bar -->
    <Navbar
      :is-authenticated="isAuthenticated"
      :current-user="currentUser"
      @toggle-auth="toggleAuth"
      @open-login="handleOpenLogin"
      @open-auth="handleOpenLogin"
      @open-profile="isProfileModalOpen = true"
    />

    <!-- Main Content Area -->
    <main class="flex-1">
      <!-- Hero Section (US1) -->
      <HeroSection
        title="A voz do seu bairro tem força em Pouso Alegre."
        location="Pouso Alegre, MG"
        @explore-click="handleExploreClick"
        @report-click="handleReportClick"
      />

      <!-- Priority Reports Showcase (RF05: Relevância Pública & Quórum 60%) -->
      <PriorityReportsSection
        @explore-feed="handleExploreClick"
        @view-details="handlePriorityViewDetails"
      />

      <!-- Live Community Reports (Spec 004) -->
      <section id="relatos-comunitarios" class="border-t border-slate-200">
        <ReportsIndex @require-auth="handleOpenLogin" />
      </section>

      <!-- Quick Report Section (US3) -->
      <QuickReportSection
        :is-authenticated="isAuthenticated"
        @submit-draft="handleSubmitDraft"
      />
    </main>

    <!-- Institutional Footer -->
    <FooterSection />

    <!-- Modals & Overlays -->
    <AuthDialog
      :open="isAuthModalOpen"
      :initial-tab="authModalTab"
      @update:open="(val) => (isAuthModalOpen = val)"
      @success="handleAuthSuccess"
    />

    <ProfileDialog
      :open="isProfileModalOpen"
      @update:open="(val) => (isProfileModalOpen = val)"
    />

    <FullReportDialog
      :open="isFullReportModalOpen"
      :initial-data="draftReportData"
      @update:open="(val) => (isFullReportModalOpen = val)"
      @submit="handleFullReportSubmit"
    />

    <!-- Priority Report Details Dialog (RF05) -->
    <ShowReportDialog
      :open="isPriorityShowOpen"
      :report="selectedPriorityReport"
      :current-user-id="currentUser?.id"
      @update:open="(val) => (isPriorityShowOpen = val)"
      @voted="handlePriorityVoted"
      @require-auth="handleOpenLogin"
    />

    <!-- Global Toast Container -->
    <Toaster />
  </div>
</template>
