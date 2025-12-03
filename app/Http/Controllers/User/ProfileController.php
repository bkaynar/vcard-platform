<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Intervention\Image\ImageManager;
use Intervention\Image\Encoders\WebpEncoder;


class ProfileController extends Controller
{
    public function edit()
    {
        /** @var User $user */
        $user = Auth::user();

        return Inertia::render('User/Profile/Edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'registration_number' => $user->registration_number,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'bio' => $user->bio,
                'profile_photo' => $user->profile_photo,
                'cover_photo' => $user->cover_photo,
                'profile_photo_url' => $user->profile_photo
                    ? asset("storage/{$user->profile_photo}")
                    : asset('images/default-avatar.png'),
                'cover_photo_url' => $user->cover_photo
                    ? asset("storage/{$user->cover_photo}")
                    : asset('images/default-cover.jpg'),
                'socials' => $user->socials ?? [],
                'company_info' => $user->company_info ?? null,
                'bank_info' => $user->bank_info ?? [],
                'documents' => $user->documents ?? [],
            ]
        ]);
    }

    public function update(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:5120'], // 5 MB
            'cover_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:5120'],
            'socials' => ['nullable', 'array'],
            'socials.*.platform' => ['required', 'string', 'max:50'],
            'socials.*.username' => ['required', 'string', 'max:255'],
            // Firma bilgisi
            'company_info' => ['nullable', 'array'],
            'company_info.company_name' => ['nullable', 'string', 'max:255'],
            'company_info.company_title' => ['nullable', 'string', 'max:255'],
            'company_info.tax_office' => ['nullable', 'string', 'max:255'],
            'company_info.tax_number' => ['nullable', 'string', 'max:50'],
            'company_info.company_address' => ['nullable', 'string', 'max:500'],
            // Banka bilgileri
            'bank_info' => ['nullable', 'array'],
            'bank_info.*.bank_name' => ['nullable', 'string', 'max:100'],
            'bank_info.*.account_holder' => ['nullable', 'string', 'max:255'],
            'bank_info.*.iban' => ['nullable', 'string', 'max:34'],
            'bank_info.*.branch_name' => ['nullable', 'string', 'max:100'],
            // Dokümanlar
            'documents' => ['nullable', 'array'],
            'documents.*.title' => ['required', 'string', 'max:255'],
            'documents.*.file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'], // 10 MB
        ]);

        // ImageManager oluştur (her iki işlemde de kullanacağız)
        $manager = new ImageManager(new \Intervention\Image\Drivers\Gd\Driver());

        // Profil fotoğrafı yükleme
        if ($request->hasFile('profile_photo')) {
            // Eski fotoğrafı sil
            if ($user->profile_photo) {
                Storage::disk('public')->delete($user->profile_photo);
            }

            $file = $request->file('profile_photo');
            $filename = uniqid('profile_') . '.webp';

            try {
                // Yeni API: read -> encode
                $image = $manager->read($file->getPathname())->encode(new WebpEncoder(), 80);

                $path = 'profile-photos/' . $filename;
                Storage::disk('public')->put($path, (string)$image);

                $user->profile_photo = $path;
            } catch (\Exception $e) {
                return back()->withErrors(['profile_photo' => 'Profil fotoğrafı işlenirken bir hata oluştu: ' . $e->getMessage()]);
            }
        }

        // Kapak fotoğrafı yükleme
        if ($request->hasFile('cover_photo')) {
            // Eski fotoğrafı sil
            if ($user->cover_photo) {
                Storage::disk('public')->delete($user->cover_photo);
            }

            $file = $request->file('cover_photo');
            $filename = uniqid('cover_') . '.webp';

            try {
                $image = $manager->read($file->getPathname())->encode(new WebpEncoder(), 80);

                $path = 'cover-photos/' . $filename;
                Storage::disk('public')->put($path, (string)$image);

                $user->cover_photo = $path;
            } catch (\Exception $e) {
                return back()->withErrors(['cover_photo' => 'Kapak fotoğrafı işlenirken bir hata oluştu: ' . $e->getMessage()]);
            }
        }

        // Sosyal medya verilerini işle
        $socialsArray = [];
        if ($request->has('socials') && is_array($request->socials)) {
            foreach ($request->socials as $social) {
                if (!empty($social['platform']) && !empty($social['username'])) {
                    $socialsArray[$social['platform']] = $social['username'];
                }
            }
        }

        // Firma bilgilerini işle
        $companyInfo = null;
        if ($request->has('company_info') && is_array($request->company_info)) {
            $company = $request->company_info;
            if (!empty($company['company_name']) || !empty($company['tax_office']) ||
                !empty($company['tax_number']) || !empty($company['company_address']) || !empty($company['company_title'])) {
                $companyInfo = [
                    'company_name' => $company['company_name'] ?? '',
                    'company_title' => $company['company_title'] ?? '',
                    'tax_office' => $company['tax_office'] ?? '',
                    'tax_number' => $company['tax_number'] ?? '',
                    'company_address' => $company['company_address'] ?? '',
                ];
            }
        }

        // Banka bilgilerini işle - birden fazla banka hesabı desteklenir
        $bankInfoArray = [];
        if ($request->has('bank_info') && is_array($request->bank_info)) {
            foreach ($request->bank_info as $bank) {
                // Sadece dolu banka bilgilerini ekle
                if (!empty($bank['bank_name']) && !empty($bank['account_holder']) && !empty($bank['iban'])) {
                    $bankInfoArray[] = [
                        'bank_name' => trim($bank['bank_name']),
                        'account_holder' => trim($bank['account_holder']),
                        'iban' => trim($bank['iban']),
                        'branch_name' => !empty($bank['branch_name']) ? trim($bank['branch_name']) : '',
                    ];
                }
            }
        }

        // Dokümanları işle
        $documentsArray = [];
        if ($request->has('documents') && is_array($request->documents)) {
            foreach ($request->documents as $doc) {
                if (!empty($doc['title'])) {
                    $documentEntry = ['title' => $doc['title']];

                    // Yeni dosya yüklendiyse
                    if (isset($doc['file']) && $doc['file'] instanceof \Illuminate\Http\UploadedFile) {
                        $file = $doc['file'];
                        $filename = uniqid('doc_') . '.pdf';
                        $path = 'documents/' . $filename;

                        Storage::disk('public')->put($path, file_get_contents($file->getPathname()));
                        $documentEntry['file_path'] = $path;
                    }
                    // Mevcut dosya varsa koru
                    elseif (isset($doc['file_path'])) {
                        $documentEntry['file_path'] = $doc['file_path'];
                    }

                    // Sadece dosya yolu varsa ekle (boş doküman eklemeyi önle)
                    if (isset($documentEntry['file_path'])) {
                        $documentsArray[] = $documentEntry;
                    }
                }
            }
        }

        // Kullanıcı bilgilerini güncelle (username hariç)
        $user->update([
            'name' => $request->name,
            'registration_number' => $request->registration_number,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'bio' => $request->bio,
            'socials' => $socialsArray,
            'company_info' => $companyInfo,
            'bank_info' => $bankInfoArray,
            'documents' => $documentsArray,
        ]);

        return redirect()->route('user.profile.edit')->with('success', 'Profil başarıyla güncellendi!');
    }

    public function destroyProfilePhoto()
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
            $user->update(['profile_photo' => null]);
        }

        return redirect()->route('user.profile.edit')->with('success', 'Profil fotoğrafı silindi!');
    }

    public function destroyCoverPhoto()
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->cover_photo) {
            Storage::disk('public')->delete($user->cover_photo);
            $user->update(['cover_photo' => null]);
        }

        return redirect()->route('user.profile.edit')->with('success', 'Kapak fotoğrafı silindi!');
    }
}
