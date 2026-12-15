<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Services\CustomerContactService;
use Illuminate\Http\Request;

class CustomerContactController extends Controller
{
    public function __construct(private CustomerContactService $contacts) {}

    /**
     * Show the form for creating a new contact.
     */
    public function create(Request $request, Customer $customer)
    {
        $this->authorizeManage($customer);

        $inside = $request->routeIs('inside-sales.*');

        return view('customer_contacts.create', [
            'customer' => $customer,
            'routePrefix' => $inside ? 'inside-sales.customer-contacts.' : 'customer-contacts.',
            'showRoute' => $inside ? 'inside-sales.customers.show' : 'customers.show',
        ]);
    }

    /**
     * Store a newly created contact.
     */
    public function store(Request $request, Customer $customer)
    {
        $this->authorizeManage($customer);

        $validated = $this->validateContact($request);
        $validated['is_primary'] = $request->boolean('is_primary');

        $this->contacts->create($customer, $validated);

        return $this->redirectToCustomer($request, $customer, __('PIC added successfully.'));
    }

    /**
     * Show the form for editing a contact.
     */
    public function edit(Request $request, CustomerContact $customerContact)
    {
        $this->authorizeManage($customerContact->customer);

        $customer = $customerContact->customer;
        $inside = $request->routeIs('inside-sales.*');

        return view('customer_contacts.edit', [
            'customerContact' => $customerContact,
            'customer' => $customer,
            'routePrefix' => $inside ? 'inside-sales.customer-contacts.' : 'customer-contacts.',
            'showRoute' => $inside ? 'inside-sales.customers.show' : 'customers.show',
        ]);
    }

    /**
     * Update the specified contact.
     */
    public function update(Request $request, CustomerContact $customerContact)
    {
        $this->authorizeManage($customerContact->customer);

        $validated = $this->validateContact($request);
        $validated['is_primary'] = $request->boolean('is_primary');

        $this->contacts->update($customerContact, $validated);

        return $this->redirectToCustomer($request, $customerContact->customer, __('PIC updated successfully.'));
    }

    /**
     * Toggle primary PIC dari daftar contacts.
     */
    public function togglePrimary(Request $request, CustomerContact $customerContact)
    {
        $this->authorizeManage($customerContact->customer);

        if (! $customerContact->is_primary) {
            $this->contacts->setPrimary($customerContact);
        } else {
            $this->contacts->update($customerContact, ['is_primary' => false]);
        }

        return $this->redirectToCustomer($request, $customerContact->customer);
    }

    /**
     * Remove the specified contact.
     */
    public function destroy(Request $request, CustomerContact $customerContact)
    {
        $this->authorizeManage($customerContact->customer);

        $customer = $customerContact->customer;
        $this->contacts->delete($customerContact);

        return $this->redirectToCustomer($request, $customer, __('PIC deleted successfully.'));
    }

    private function authorizeManage(Customer $customer): void
    {
        $this->authorize('update', $customer);

        abort_if($customer->isArchived(), 403, __('Archived customers are read-only.'));
    }

    private function redirectToCustomer(Request $request, Customer $customer, ?string $message = null)
    {
        $route = $request->routeIs('inside-sales.*')
            ? 'inside-sales.customers.show'
            : 'customers.show';

        $redirect = redirect()->route($route, $customer);

        return $message ? $redirect->with('success', $message) : $redirect;
    }

    /** @return array<string,mixed> */
    private function validateContact(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'position' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255',
            'whatsapp' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
        ]);
    }
}
