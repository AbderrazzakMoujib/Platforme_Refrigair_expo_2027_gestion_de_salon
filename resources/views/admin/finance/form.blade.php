<x-admin.layout :admin="$admin" :admin-initials="$adminInitials">
    <div class="mx-auto max-w-2xl space-y-6">
        <a href="{{ route('admin.finance.index') }}" class="text-sm font-bold text-blue-700">← Équipe Finance</a>
        <header><p class="text-sm font-bold uppercase tracking-widest text-blue-600">Administration des accès</p><h1 class="mt-1 text-3xl font-extrabold text-[#0F2347]">{{ $editing ? 'Modifier le compte Finance' : 'Créer un compte Finance' }}</h1></header>
        @if ($errors->any())<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800"><ul class="list-disc space-y-1 pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ $editing ? route('admin.finance.update', $financeUser) : route('admin.finance.store') }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">@csrf @if($editing) @method('PUT') @endif
            <label class="block text-sm font-bold text-[#0F2347]">Nom complet<input name="name" required maxlength="255" value="{{ old('name', $financeUser->name) }}" autocomplete="name" class="mt-1 w-full rounded-xl border-slate-300 focus:border-blue-600 focus:ring-blue-600"></label>
            <label class="block text-sm font-bold text-[#0F2347]">E-mail professionnel<input type="email" name="email" required maxlength="255" value="{{ old('email', $financeUser->email) }}" autocomplete="email" class="mt-1 w-full rounded-xl border-slate-300 focus:border-blue-600 focus:ring-blue-600"></label>
            @if ($editing)
                <div class="border-t border-slate-100 pt-5"><p class="font-extrabold text-[#0F2347]">Réinitialiser le mot de passe (facultatif)</p><label class="mt-3 block text-sm font-bold text-slate-700">Mot de passe<input type="password" name="password" autocomplete="new-password" class="mt-1 w-full rounded-xl border-slate-300 focus:border-blue-600 focus:ring-blue-600"><span class="mt-1 block text-xs font-normal text-slate-500">12 caractères minimum, avec majuscules, minuscules et chiffres.</span></label><label class="mt-4 block text-sm font-bold text-slate-700">Confirmer le mot de passe<input type="password" name="password_confirmation" autocomplete="new-password" class="mt-1 w-full rounded-xl border-slate-300 focus:border-blue-600 focus:ring-blue-600"></label></div>
            @else
                <div class="rounded-xl border border-blue-100 bg-blue-50 p-4"><p class="font-bold text-[#0F2347]">Activation du compte</p><p class="mt-1 text-sm text-slate-600">Un lien d’invitation sécurisé sera envoyé par email afin que le responsable Finance définisse son mot de passe.</p></div>
            @endif
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end"><a href="{{ route('admin.finance.index') }}" class="rounded-xl border border-slate-200 px-5 py-3 text-center text-sm font-bold text-slate-700">Annuler</a><button class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-extrabold text-white hover:bg-blue-700">{{ $editing ? 'Enregistrer' : 'Créer le compte' }}</button></div>
        </form>
    </div>
</x-admin.layout>
