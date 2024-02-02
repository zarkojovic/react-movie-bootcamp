export function useFetch(url) {
    return new Promise(async (resolve, reject) => {
        try {
            const res = await fetch(url);
            if (!res.ok) {
                throw new Error("Network response was not ok");
            }
            const data = await res.json();
            resolve(data);
        } catch (err) {
            reject(err);
        }
    });
}
