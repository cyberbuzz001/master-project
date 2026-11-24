"use client";

import { useEffect } from "react";

export default function OfficeRedirectPage() {
  useEffect(() => {
    const targetUrl = process.env.NEXT_PUBLIC_API_URL
      ? `${process.env.NEXT_PUBLIC_API_URL.replace(/\/$/, "")}/office`
      : "https://api.expertstocks.in/office";
    window.location.replace(targetUrl);
  }, []);

  return (
    <main className="grid min-h-screen place-items-center p-6 text-white bg-[#05070B]">
      <div className="text-center space-y-3" role="status">
        <div className="inline-block size-8 animate-spin rounded-full border-4 border-cyan-400 border-t-transparent" />
        <h1 className="text-lg font-semibold">Opening Expert Stocks Office...</h1>
        <p className="text-sm text-slate-400">
          Redirecting to the back-office console. If you are not redirected automatically,{" "}
          <a href="https://api.expertstocks.in/office" className="text-cyan-400 underline font-medium">
            click here to continue
          </a>.
        </p>
      </div>
    </main>
  );
}
